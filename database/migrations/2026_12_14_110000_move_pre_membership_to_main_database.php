<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Moves pre_membership from the Membership database into the main database, keeping the same ids,
 * with foreign keys to districts, municipalities and barangays (moved by 2026_12_14_100000).
 *
 * The Membership table is only read, never changed, so it stays as a backup until it is dropped by hand.
 * Laravel runs this migration inside one transaction on SQL Server: if any check fails, nothing is kept.
 */
return new class extends Migration
{
    private const SOURCE_CONNECTION = 'sqlSrvMembership';

    private const TABLE_NAME = 'pre_membership';

    /** SQL Server allows at most 2100 parameters per query: 90 rows x 20 columns stays below it. */
    private const ROWS_PER_INSERT = 90;

    /** Columns of the production table (checked 2026-12-14). */
    private const COPIED_COLUMNS = [
        'id', 'first_name', 'middle_name', 'last_name', 'spouse', 'joint', 'single', 'date_of_birth',
        'contact_no', 'district_id', 'municipality_id', 'barangay_id', 'sitio', 'date_and_time_conducted',
        'pms_conductor', 'place_conducted', 'juridical', 'created_at', 'updated_at', 'deleted_at',
    ];

    /** @var array<string, string> pre_membership column => referenced table in the main database */
    private const REFERENCED_TABLES = [
        'district_id' => 'districts',
        'municipality_id' => 'municipalities',
        'barangay_id' => 'barangays',
    ];

    public function up(): void
    {
        $this->ensureSourceTableCanBeCopied();

        Schema::create(self::TABLE_NAME, function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('spouse')->nullable();
            $table->integer('joint');
            $table->integer('single');
            $table->date('date_of_birth');
            $table->string('contact_no')->nullable();
            $table->foreignId('district_id')->index()->constrained('districts');
            $table->foreignId('municipality_id')->index()->constrained('municipalities');
            $table->foreignId('barangay_id')->nullable()->index()->constrained('barangays');
            $table->string('sitio')->nullable();
            $table->dateTime('date_and_time_conducted');
            $table->string('pms_conductor');
            $table->string('place_conducted');
            $table->integer('juridical')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        $this->copyRowsFromMembershipDatabase();
    }

    public function down(): void
    {
        Schema::dropIfExists(self::TABLE_NAME);
    }

    private function sourceTableExists(): bool
    {
        return DB::connection(self::SOURCE_CONNECTION)->getSchemaBuilder()->hasTable(self::TABLE_NAME);
    }

    /**
     * Stop before changing anything if the copy would lose data or break the new foreign keys.
     */
    private function ensureSourceTableCanBeCopied(): void
    {
        if (! $this->sourceTableExists()) {
            return; // fresh install: nothing to copy
        }

        $sourceConnection = DB::connection(self::SOURCE_CONNECTION);
        $problems = [];

        $uncopiedColumns = array_diff($sourceConnection->getSchemaBuilder()->getColumnListing(self::TABLE_NAME), self::COPIED_COLUMNS);
        if ($uncopiedColumns !== []) {
            $problems[] = self::TABLE_NAME.' has columns this migration does not copy: '.implode(', ', $uncopiedColumns);
        }

        // The referenced tables are in the main database, so compare the distinct ids in PHP.
        foreach (self::REFERENCED_TABLES as $referenceColumn => $referencedTable) {
            $usedIds = $sourceConnection->table(self::TABLE_NAME)->whereNotNull($referenceColumn)->distinct()->pluck($referenceColumn);
            $existingIds = DB::table($referencedTable)->pluck('id');
            $missingIds = $usedIds->diff($existingIds);

            if ($missingIds->isNotEmpty()) {
                $problems[] = "{$referenceColumn} values missing from {$referencedTable}: ".$missingIds->sort()->implode(', ');
            }
        }

        if ($problems !== []) {
            throw new RuntimeException("Cannot move pre_membership to the main database:\n- ".implode("\n- ", $problems));
        }
    }

    private function copyRowsFromMembershipDatabase(): void
    {
        if (! $this->sourceTableExists()) {
            return;
        }

        $sourceConnection = DB::connection(self::SOURCE_CONNECTION);
        $sourceColumns = $sourceConnection->getSchemaBuilder()->getColumnListing(self::TABLE_NAME);
        $copiedColumns = array_values(array_intersect(self::COPIED_COLUMNS, $sourceColumns));
        $isSqlServer = DB::getDriverName() === 'sqlsrv';

        // Keep the original ids even though the new id column is auto-increment.
        if ($isSqlServer) {
            DB::unprepared('SET IDENTITY_INSERT ['.self::TABLE_NAME.'] ON');
        }

        try {
            $sourceConnection->table(self::TABLE_NAME)
                ->select($copiedColumns)
                ->orderBy('id')
                ->chunk(self::ROWS_PER_INSERT, function ($sourceRows) {
                    DB::table(self::TABLE_NAME)->insert($sourceRows->map(fn ($sourceRow) => (array) $sourceRow)->all());
                });
        } finally {
            if ($isSqlServer) {
                DB::unprepared('SET IDENTITY_INSERT ['.self::TABLE_NAME.'] OFF');
            }
        }

        $sourceRowCount = $sourceConnection->table(self::TABLE_NAME)->count();
        $copiedRowCount = DB::table(self::TABLE_NAME)->count();

        if ($sourceRowCount !== $copiedRowCount) {
            throw new RuntimeException("Copied {$copiedRowCount} of {$sourceRowCount} rows into ".self::TABLE_NAME.'.');
        }
    }
};
