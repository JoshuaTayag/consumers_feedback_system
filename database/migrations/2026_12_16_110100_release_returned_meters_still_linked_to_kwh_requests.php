<?php

use App\Models\ChangeMeterRequest;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * One-time repair. The old Return button put some meters back in stock (Available) but left them
 * linked to their kWh meter request, and left the meter on its change meter request as the new meter.
 * Those meters could not be assigned again. This marks each leftover link "Returned to Stock"
 * (kept for the audit trail) and clears the new meter no. of a change meter request that is not completed.
 * Links whose change meter request is completed are left alone and counted, to be checked by hand.
 */
return new class extends Migration
{
    public function up(): void
    {
        $leftoverAssignments = DB::table('kwh_meter_request_serial_numbers as assignments')
            ->join('meters', 'meters.id', '=', 'assignments.meter_id')
            ->leftJoin('change_meter_requests', 'change_meter_requests.id', '=', 'assignments.change_meter_request_id')
            ->whereNull('assignments.deleted_at')
            ->whereNull('assignments.returned_at')
            ->whereNull('meters.deleted_at')
            ->where('meters.status', 0)
            ->select(
                'assignments.id',
                'meters.serial_number',
                'change_meter_requests.id as change_meter_request_id',
                'change_meter_requests.status as change_meter_request_status',
                'change_meter_requests.new_meter_no',
            )
            ->get();

        $repairedCount = 0;
        $skippedCompletedCount = 0;

        foreach ($leftoverAssignments as $assignment) {
            if ((int) $assignment->change_meter_request_status === ChangeMeterRequest::STATUS_ACTED_COMPLETED) {
                $skippedCompletedCount++;

                continue;
            }

            DB::transaction(function () use ($assignment) {
                DB::table('kwh_meter_request_serial_numbers')
                    ->where('id', $assignment->id)
                    ->update(['returned_at' => now(), 'updated_at' => now()]);

                if ($assignment->change_meter_request_id !== null && $assignment->new_meter_no === $assignment->serial_number) {
                    DB::table('change_meter_requests')
                        ->where('id', $assignment->change_meter_request_id)
                        ->update(['new_meter_no' => null, 'updated_at' => now()]);
                }
            });

            $repairedCount++;
        }

        if (app()->runningInConsole() && ! app()->runningUnitTests()) {
            echo "  Meters released from old kWh meter request links: {$repairedCount}".PHP_EOL;

            if ($skippedCompletedCount > 0) {
                echo "  Left alone (change meter request is completed, please check by hand): {$skippedCompletedCount}".PHP_EOL;
            }
        }
    }

    public function down(): void
    {
        // Data repair only.
    }
};
