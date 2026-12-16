<?php

namespace App\Services\Meter;

use App\Models\DataManagement\MeterType;
use App\Models\Meter;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The one place that counts how many meters of each type can still be promised to a new request.
 *
 * Available = meters in stock (status Available, no account number)
 *           - meters still owed to open kWh meter requests (approved or waiting; not liquidated, not disapproved)
 *
 * Change meter requests are not counted: their meters come from a kWh meter request.
 */
class MeterAvailabilityService
{
    /**
     * Every meter type with these counts, in one query:
     * stock_count, reserved_count (meters owed to open kWh meter requests) and available_count (never below 0).
     * $excludeKwhMeterRequestId leaves out the request being edited, so it does not reserve against itself.
     */
    public function meterTypesWithAvailability(?int $excludeKwhMeterRequestId = null): Collection
    {
        $meterTypes = MeterType::query()
            ->select('meter_types.*')
            ->selectSub($this->stockQuery(), 'stock_count')
            ->selectSub($this->reservedByKwhMeterQuery($excludeKwhMeterRequestId), 'reserved_count')
            ->orderBy('meter_code')
            ->get();

        foreach ($meterTypes as $meterType) {
            $meterType->stock_count = (int) $meterType->stock_count;
            $meterType->reserved_count = (int) $meterType->reserved_count;
            $meterType->available_count = max(0, $meterType->stock_count - $meterType->reserved_count);
        }

        return $meterTypes;
    }

    /** Totals for the cards on the Meters page. */
    public function summary(): array
    {
        $meterTypes = $this->meterTypesWithAvailability();
        $meterCountsByStatus = Meter::query()
            ->selectRaw('status, COUNT(*) as meter_count')
            ->groupBy('status')
            ->pluck('meter_count', 'status');

        $reservedTotal = (int) $meterTypes->sum('reserved_count');
        $totalMeters = (int) $meterCountsByStatus->sum();
        $availableTotal = (int) $meterTypes->sum('available_count');

        return [
            'meter_type_count' => $meterTypes->count(),
            'total_meters' => $totalMeters,
            'in_stock' => (int) $meterTypes->sum('stock_count'),
            'assigned' => (int) ($meterCountsByStatus[Meter::STATUS_ASSIGNED] ?? 0),
            'reserved' => $reservedTotal,
            'available' => $availableTotal,
            'available_percentage' => $totalMeters > 0 ? round($availableTotal / $totalMeters * 100, 1) : 0,
            'reserved_percentage' => $totalMeters > 0 ? round($reservedTotal / $totalMeters * 100, 1) : 0,
        ];
    }

    private function stockQuery(): Builder
    {
        return DB::table('meters')
            ->selectRaw('COUNT(*)')
            ->whereColumn('meters.meter_type_id', 'meter_types.id')
            ->where('meters.status', Meter::STATUS_AVAILABLE)
            ->whereNull('meters.account_number')
            ->whereNull('meters.deleted_at');
    }

    private function reservedByKwhMeterQuery(?int $excludeKwhMeterRequestId): Builder
    {
        $assignedCounts = DB::table('kwh_meter_request_serial_numbers')
            ->select('kwh_meter_request_id')
            ->selectRaw('COUNT(*) as meter_count')
            ->whereNull('deleted_at')
            ->whereNull('returned_at')
            ->groupBy('kwh_meter_request_id');

        return DB::table('kwh_meter_requests as open_requests')
            ->leftJoinSub($assignedCounts, 'assigned_counts', 'assigned_counts.kwh_meter_request_id', '=', 'open_requests.id')
            ->selectRaw('COALESCE(SUM(CASE WHEN open_requests.quantity > COALESCE(assigned_counts.meter_count, 0) THEN open_requests.quantity - COALESCE(assigned_counts.meter_count, 0) ELSE 0 END), 0)')
            ->whereColumn('open_requests.meter_code_id', 'meter_types.id')
            ->whereNull('open_requests.deleted_at')
            ->whereNull('open_requests.disapproved_at')
            ->where('open_requests.is_liquidated', false)
            ->when($excludeKwhMeterRequestId, fn (Builder $query) => $query->where('open_requests.id', '!=', $excludeKwhMeterRequestId));
    }
}
