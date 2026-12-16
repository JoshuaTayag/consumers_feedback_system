<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Activities are saved with a date range and a time range (from/to), but the original
 * migration only created one date and one time column. Production may already have the
 * from/to columns (added by hand), so each column is added only when it is missing, the
 * old single date/time is copied into the new columns, and the old columns are dropped.
 */
return new class extends Migration
{
    private const NEW_COLUMNS = [
        'date_conducted_from' => ['type' => 'date', 'copyFrom' => 'date_conducted'],
        'date_conducted_to' => ['type' => 'date', 'copyFrom' => 'date_conducted'],
        'time_conducted_from' => ['type' => 'time', 'copyFrom' => 'time_conducted'],
        'time_conducted_to' => ['type' => 'time', 'copyFrom' => 'time_conducted'],
    ];

    public function up(): void
    {
        foreach (self::NEW_COLUMNS as $columnName => $column) {
            if (! Schema::hasColumn('electrician_activities', $columnName)) {
                Schema::table('electrician_activities', function (Blueprint $table) use ($columnName, $column) {
                    $table->{$column['type']}($columnName)->nullable();
                });
            }
        }

        foreach (self::NEW_COLUMNS as $columnName => $column) {
            if (Schema::hasColumn('electrician_activities', $column['copyFrom'])) {
                DB::table('electrician_activities')
                    ->whereNull($columnName)
                    ->update([$columnName => DB::raw($column['copyFrom'])]);
            }
        }

        foreach (['date_conducted', 'time_conducted'] as $oldColumnName) {
            if (Schema::hasColumn('electrician_activities', $oldColumnName)) {
                Schema::table('electrician_activities', function (Blueprint $table) use ($oldColumnName) {
                    $table->dropColumn($oldColumnName);
                });
            }
        }
    }

    public function down(): void
    {
        // The old single date/time columns are not restored: the app only uses the from/to columns.
    }
};
