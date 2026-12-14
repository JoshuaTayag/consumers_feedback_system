<?php

namespace Tests\Concerns;

use App\Models\ChangeMeterRequest;
use App\Models\DataManagement\Area;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\Feeder;
use App\Models\DataManagement\MeterType;
use App\Models\DataManagement\Municipality;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Change meter request test data: the address/area records, the legacy Housewiring and
 * Billing tables (not created by our migrations), requests, crews and kWh meter inventory.
 * Use together with InsertsPlaceholderRows and call setUpChangeMeterRecords() in setUp().
 */
trait CreatesChangeMeterRecords
{
    protected const ACCOUNT_NUMBER = '0101234567';

    protected Area $area;

    protected Feeder $feeder;

    protected Municipality $municipality;

    protected Barangay $barangay;

    protected function setUpChangeMeterRecords(): void
    {
        $this->area = Area::factory()->create();
        $this->feeder = Feeder::factory()->create(['area_id' => $this->area->id]);
        $this->municipality = Municipality::factory()->create();
        $this->barangay = Barangay::factory()->create(['municipality_id' => $this->municipality->id]);

        $this->createLegacyTables();
    }

    private function createLegacyTables(): void
    {
        Schema::connection('sqlSrvHousewiring')->create('Transaction Table', function (Blueprint $table) {
            $table->string('SCONo');
            $table->float('Kwhm Deposit')->nullable();
            $table->float('Calibration')->nullable();
            $table->float('VATPercentage')->nullable();
            $table->float('WireUnitCost')->nullable();
            $table->float('MeterSeal')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::connection('sqlSrvHousewiring')->create('Service Connect Table', function (Blueprint $table) {
            $table->string('SCONo');
            foreach (['Lastname', 'Firstname', 'ProcessDate', 'ConsumerType', 'MeterNo', 'Remarks', 'Qty', 'LogName', 'ContactNo', 'Location', 'Address', 'OwnerCP', 'Municipality', 'Brgy', 'Sitio'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::connection('sqlSrvBilling')->create('Consumers Table', function (Blueprint $table) {
            $table->string('Accnt No')->primary();
            foreach (['Serial No', 'Remarks', 'Brand', 'TypeMtr', 'emailadd', 'latitude', 'longitude'] as $column) {
                $table->string($column)->nullable();
            }
        });
    }

    protected function createBillingConsumer(array $attributes = []): void
    {
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert($attributes + [
            'Accnt No' => self::ACCOUNT_NUMBER,
            'Serial No' => 'OLD-METER-1',
            'Remarks' => 'EXISTING',
        ]);
    }

    protected function billingConsumer(): ?object
    {
        return DB::connection('sqlSrvBilling')->table('Consumers Table')->where('Accnt No', self::ACCOUNT_NUMBER)->first();
    }

    protected function createChangeMeterRequest(array $attributes = []): ChangeMeterRequest
    {
        $this->insertPlaceholderRow('change_meter_requests', $attributes + [
            'control_no' => 'CM-26-'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'account_number' => self::ACCOUNT_NUMBER,
            'first_name' => 'JUAN',
            'last_name' => 'DELA CRUZ',
            'contact_no' => '09171234567',
            'area_id' => $this->area->id,
            'feeder_id' => $this->feeder->id,
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangay->id,
            'old_meter_no' => 'OLD-METER-1',
            'process_date' => '2026-12-01',
            'status' => null,
            'created_by' => User::factory()->create()->id,
            'created_at' => now(),
        ]);

        return ChangeMeterRequest::query()->latest('id')->firstOrFail();
    }

    protected function createContractor(int $status = 1, ?int $userId = null): int
    {
        $this->insertPlaceholderRow('change_meter_contractors', ['first_name' => 'PEDRO', 'last_name' => 'REYES', 'status' => $status, 'user_id' => $userId]);

        return (int) DB::table('change_meter_contractors')->max('id');
    }

    /**
     * An approved kWh meter request with one meter, linked to the given change meter request
     * the way "Assign Meter" leaves it.
     *
     * @return array{kwhMeterRequestId: int, meter: Meter, meterType: MeterType}
     */
    protected function assignInventoryMeter(ChangeMeterRequest $changeMeterRequest, string $serialNumber = 'NEW-METER-9'): array
    {
        $meterType = MeterType::factory()->create(['meter_brand' => 'ACME', 'meter_code' => 'AC-1']);

        $this->insertPlaceholderRow('kwh_meter_requests', [
            'control_no' => 'KWH-26-00001',
            'user_id' => User::factory()->create()->id,
            'meter_code_id' => $meterType->id,
            'quantity' => 1,
            'approved_at' => now(),
        ]);
        $kwhMeterRequestId = (int) DB::table('kwh_meter_requests')->max('id');

        $this->insertPlaceholderRow('meters', [
            'meter_type_id' => $meterType->id,
            'serial_number' => $serialNumber,
            'leyeco_seal_number' => 'L5-'.$serialNumber,
            'erc_seal_number' => 'ERC-'.$serialNumber,
            'control_type' => 'Change Meter',
            'control_no' => $changeMeterRequest->control_no,
            'account_number' => $changeMeterRequest->account_number,
        ]);
        $meter = Meter::query()->latest('id')->firstOrFail();

        $this->insertPlaceholderRow('kwh_meter_request_serial_numbers', [
            'meter_id' => $meter->id,
            'kwh_meter_request_id' => $kwhMeterRequestId,
            'change_meter_request_id' => $changeMeterRequest->id,
            'status' => 0,
        ]);

        $changeMeterRequest->update(['kwh_meter_request_id' => $kwhMeterRequestId, 'new_meter_no' => $serialNumber]);

        return ['kwhMeterRequestId' => $kwhMeterRequestId, 'meter' => $meter, 'meterType' => $meterType];
    }
}
