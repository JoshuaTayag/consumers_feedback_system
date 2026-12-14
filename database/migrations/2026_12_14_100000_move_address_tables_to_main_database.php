<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves districts, municipalities and barangays from the Membership database into the main database,
 * keeping the same ids (lifelines, change_meter_requests, MRF, payment_transactions... store these ids).
 *
 * The Membership tables are only read, never changed, so they stay as a backup until they are dropped by hand.
 * Laravel runs this migration inside one transaction on SQL Server: if any check fails, nothing is kept.
 */
return new class extends Migration
{
    private const SOURCE_CONNECTION = 'sqlSrvMembership';

    /** SQL Server allows at most 2100 parameters per query: 200 rows x 6 columns stays well below it. */
    private const ROWS_PER_INSERT = 200;

    /** @var array<string, array<int, string>> table name => columns copied, in foreign key order */
    private const COPIED_COLUMNS = [
        'districts' => ['id', 'province_id', 'district_name', 'created_at', 'updated_at'],
        'municipalities' => ['id', 'district_id', 'municipality_name', 'created_at', 'updated_at', 'deleted_at'],
        'barangays' => ['id', 'municipality_id', 'barangay_name', 'created_at', 'updated_at', 'deleted_at'],
    ];

    /** @var array<string, string> table name => name column limited to 255 characters */
    private const NAME_COLUMNS = [
        'districts' => 'district_name',
        'municipalities' => 'municipality_name',
        'barangays' => 'barangay_name',
    ];

    public function up(): void
    {
        $this->ensureSourceTablesCanBeCopied();

        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('province_id');
            $table->string('district_name');
            $table->timestamps();
        });

        Schema::create('municipalities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->index()->constrained('districts');
            $table->string('municipality_name');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipality_id')->index()->constrained('municipalities');
            $table->string('barangay_name');
            $table->timestamps();
            $table->softDeletes();
        });

        foreach (array_keys(self::COPIED_COLUMNS) as $tableName) {
            $this->copyRowsFromMembershipDatabase($tableName);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('barangays');
        Schema::dropIfExists('municipalities');
        Schema::dropIfExists('districts');
    }

    /**
     * Stop before changing anything if the copy would lose data or break the new foreign keys.
     */
    private function ensureSourceTablesCanBeCopied(): void
    {
        $sourceConnection = DB::connection(self::SOURCE_CONNECTION);
        $sourceSchema = $sourceConnection->getSchemaBuilder();
        $problems = [];

        foreach (self::COPIED_COLUMNS as $tableName => $copiedColumns) {
            if (! $sourceSchema->hasTable($tableName)) {
                continue; // fresh install (or tests): nothing to copy
            }

            $uncopiedColumns = array_diff($sourceSchema->getColumnListing($tableName), $copiedColumns);
            if ($uncopiedColumns !== []) {
                $problems[] = "{$tableName} has columns this migration does not copy: ".implode(', ', $uncopiedColumns);
            }

            $nameColumn = self::NAME_COLUMNS[$tableName];
            $lengthFunction = $sourceConnection->getDriverName() === 'sqlsrv' ? 'LEN' : 'LENGTH';
            $tooLongNames = $sourceConnection->table($tableName)
                ->whereRaw("{$lengthFunction}(".$sourceConnection->getQueryGrammar()->wrap($nameColumn).') > 255')
                ->count();
            if ($tooLongNames > 0) {
                $problems[] = "{$tableName}.{$nameColumn} has {$tooLongNames} value(s) longer than 255 characters";
            }
        }

        if ($sourceSchema->hasTable('municipalities') && $sourceSchema->hasTable('districts')) {
            $orphanMunicipalityIds = $sourceConnection->table('municipalities')
                ->whereNotIn('district_id', $sourceConnection->table('districts')->select('id'))
                ->pluck('id');
            if ($orphanMunicipalityIds->isNotEmpty()) {
                $problems[] = 'municipalities with a missing district (ids): '.$orphanMunicipalityIds->implode(', ');
            }
        }

        if ($sourceSchema->hasTable('barangays') && $sourceSchema->hasTable('municipalities')) {
            $orphanBarangayIds = $sourceConnection->table('barangays')
                ->whereNotIn('municipality_id', $sourceConnection->table('municipalities')->select('id'))
                ->pluck('id');
            if ($orphanBarangayIds->isNotEmpty()) {
                $problems[] = 'barangays with a missing municipality (ids): '.$orphanBarangayIds->implode(', ');
            }
        }

        if ($problems !== []) {
            throw new RuntimeException("Cannot move address tables to the main database:\n- ".implode("\n- ", $problems));
        }
    }

    private function copyRowsFromMembershipDatabase(string $tableName): void
    {
        $sourceConnection = DB::connection(self::SOURCE_CONNECTION);

        if (! $sourceConnection->getSchemaBuilder()->hasTable($tableName)) {
            return;
        }

        $isSqlServer = DB::getDriverName() === 'sqlsrv';

        // Keep the original ids even though the new id columns are auto-increment.
        if ($isSqlServer) {
            DB::unprepared("SET IDENTITY_INSERT [{$tableName}] ON");
        }

        try {
            $sourceConnection->table($tableName)
                ->select(self::COPIED_COLUMNS[$tableName])
                ->orderBy('id')
                ->chunk(self::ROWS_PER_INSERT, function ($sourceRows) use ($tableName) {
                    DB::table($tableName)->insert($sourceRows->map(fn ($sourceRow) => (array) $sourceRow)->all());
                });
        } finally {
            if ($isSqlServer) {
                DB::unprepared("SET IDENTITY_INSERT [{$tableName}] OFF");
            }
        }

        $sourceRowCount = $sourceConnection->table($tableName)->count();
        $copiedRowCount = DB::table($tableName)->count();

        if ($sourceRowCount !== $copiedRowCount) {
            throw new RuntimeException("Copied {$copiedRowCount} of {$sourceRowCount} rows into {$tableName}.");
        }
    }
};
