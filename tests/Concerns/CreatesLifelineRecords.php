<?php

namespace Tests\Concerns;

use App\Models\DataManagement\Barangay;
use App\Models\Lifeline;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CreatesLifelineRecords
{
    protected function createLifeline(array $attributes = []): Lifeline
    {
        $barangay = Barangay::factory()->create();

        return Lifeline::create($attributes + [
            'control_no' => '2026-'.str_pad((string) fake()->unique()->numberBetween(1, 9999), 4, '0', STR_PAD_LEFT),
            'first_name' => 'Maria',
            'last_name' => 'Santos',
            'district_id' => $barangay->municipality->district_id,
            'municipality_id' => $barangay->municipality_id,
            'barangay_id' => $barangay->id,
            'postal_code' => 6500,
            'date_of_birth' => '1980-03-10',
            'marital_status' => config('constants.civil_status')[0]['id'],
            'account_no' => '0101-0001',
            'ownership' => config('constants.ownership')[0]['id'],
            'pppp_id' => 'HH-'.fake()->unique()->numberBetween(1, 99999),
            'valid_id_type' => config('constants.valid_id')[0]['id'],
            'valid_id_no' => 'ID-'.fake()->unique()->numberBetween(1, 99999),
            'date_of_application' => '2026-11-20',
            'application_status' => Lifeline::STATUS_PENDING,
        ]);
    }

    /** Billing's Consumers Table, with the lifeline flag columns. */
    protected function createBillingConsumersTable(): void
    {
        Schema::connection('sqlSrvBilling')->create('Consumers Table', function (Blueprint $table) {
            $table->string('Accnt No')->primary();
            $table->string('Name')->nullable();
            $table->string('Address')->nullable();
            $table->string('LFflag')->nullable();
            $table->date('LFdate')->nullable();
            $table->string('LFTag')->nullable();
        });
    }

    protected function createBillingAccount(string $accountNumber, array $attributes = []): void
    {
        DB::connection('sqlSrvBilling')->table('Consumers Table')->insert($attributes + [
            'Accnt No' => $accountNumber,
            'Name' => 'MARIA SANTOS',
            'Address' => 'PALO',
            'LFflag' => 'No ',
        ]);
    }

    protected function billingAccount(string $accountNumber): ?object
    {
        return DB::connection('sqlSrvBilling')->table('Consumers Table')->where('Accnt No', $accountNumber)->first();
    }
}
