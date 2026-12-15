<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Until now, disapproving a KWH *liquidation* step marked the whole request as disapproved.
 * Those requests (approved, not liquidated, but with disapproved_at) get that mark removed.
 * When no liquidation is waiting for approval, the liquidation fields are cleared as well,
 * so the requester can liquidate again. Runs once; nothing to undo.
 */
return new class extends Migration
{
    public function up(): void
    {
        $markedRequestIds = DB::table('kwh_meter_requests')
            ->whereNotNull('approved_at')
            ->whereNotNull('disapproved_at')
            ->where('is_liquidated', false)
            ->whereNull('deleted_at')
            ->pluck('id');

        foreach ($markedRequestIds as $kwhMeterRequestId) {
            $hasWaitingLiquidation = DB::table('pending')
                ->where('table_name', 'kwh_meter_requests')
                ->where('table_id', $kwhMeterRequestId)
                ->where('transaction', 'KWH Meter Request Liquidation')
                ->where('status', 0)
                ->exists();

            $changes = ['disapproved_at' => null];

            if (! $hasWaitingLiquidation) {
                $changes += [
                    'liquidated_at' => null,
                    'checked_by' => null,
                    'checked_at' => null,
                    'audited_by' => null,
                    'audited_at' => null,
                    'approved_liquidation_by' => null,
                    'approved_liquidation_at' => null,
                    'liquidation_remarks' => null,
                ];
            }

            DB::table('kwh_meter_requests')->where('id', $kwhMeterRequestId)->update($changes);
        }

        echo 'KWH requests reopened after a disapproved liquidation: '.$markedRequestIds->count().PHP_EOL;
    }

    public function down(): void
    {
        // Data repair only.
    }
};
