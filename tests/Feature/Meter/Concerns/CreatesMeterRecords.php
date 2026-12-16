<?php

namespace Tests\Feature\Meter\Concerns;

use App\Models\DataManagement\MeterType;
use App\Models\KwhMeterRequest;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Meters and kWh meter requests for the Meter Management tests. Use with InsertsPlaceholderRows. */
trait CreatesMeterRecords
{
    private int $meterNumber = 0;

    protected function createMeter(MeterType $meterType, array $attributes = []): Meter
    {
        $this->meterNumber++;

        $this->insertPlaceholderRow('meters', $attributes + [
            'meter_type_id' => $meterType->id,
            'serial_number' => "SN-{$this->meterNumber}",
            'leyeco_seal_number' => "L5-{$this->meterNumber}",
            'erc_seal_number' => "ERC-{$this->meterNumber}",
            'status' => Meter::STATUS_AVAILABLE,
            'control_type' => null,
            'control_no' => null,
            'account_number' => null,
            'kwh_meter_request_id' => null,
            'deleted_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return Meter::withTrashed()->latest('id')->firstOrFail();
    }

    protected function createKwhMeterRequest(MeterType $meterType, array $attributes = []): KwhMeterRequest
    {
        $this->insertPlaceholderRow('kwh_meter_requests', $attributes + [
            'control_no' => 'MR-26-'.str_pad((string) (DB::table('kwh_meter_requests')->count() + 1), 5, '0', STR_PAD_LEFT),
            'user_id' => User::factory()->create()->id,
            'purpose' => 'CHANGE METER STOCK',
            'meter_code_id' => $meterType->id,
            'quantity' => 2,
            'is_liquidated' => false,
            'approved_at' => now(),
            'disapproved_at' => null,
            'deleted_at' => null,
            'created_at' => now(),
        ]);

        return KwhMeterRequest::query()->latest('id')->firstOrFail();
    }

    protected function assignMeterToKwhMeterRequest(Meter $meter, KwhMeterRequest $kwhMeterRequest, array $assignmentAttributes = []): void
    {
        $this->insertPlaceholderRow('kwh_meter_request_serial_numbers', $assignmentAttributes + [
            'meter_id' => $meter->id,
            'kwh_meter_request_id' => $kwhMeterRequest->id,
            'change_meter_request_id' => null,
            'status' => 0,
            'deleted_at' => null,
            'created_at' => now(),
        ]);

        $meter->update([
            'control_type' => Meter::CONTROL_TYPE_KWH_METER_REQUEST,
            'control_no' => $kwhMeterRequest->control_no,
            'kwh_meter_request_id' => $kwhMeterRequest->id,
            'status' => Meter::STATUS_ASSIGNED,
        ]);
    }
}
