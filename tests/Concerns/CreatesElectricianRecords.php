<?php

namespace Tests\Concerns;

use App\Models\BarangayElectrician\ElectricianActivity;
use App\Models\BarangayElectrician\ElectricianComplaint;
use App\Models\DataManagement\Barangay;
use App\Models\Electrician;

trait CreatesElectricianRecords
{
    protected function createElectrician(array $attributes = []): Electrician
    {
        return Electrician::create($attributes + [
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'sex' => 0,
            'civil_status' => config('constants.civil_status')[0]['id'],
            'date_of_birth' => '1990-01-15',
            'valid_id_type' => config('constants.valid_id')[0]['id'],
            'valid_id_number' => 'ID-123',
            'primary_contact_no' => '09171234567',
            'application_type' => 1,
            'application_status' => Electrician::STATUS_APPROVED,
            'date_of_application' => now()->subMonth()->format('Y-m-d'),
        ]);
    }

    protected function createComplaint(Electrician $electrician, array $attributes = []): ElectricianComplaint
    {
        $barangay = Barangay::factory()->create();

        return ElectricianComplaint::create($attributes + [
            'date' => now()->subDay()->format('Y-m-d'),
            'complainant_name' => 'Maria Santos',
            'electrician_id' => $electrician->id,
            'act_of_misconduct' => config('constants.act_of_misconduct')[0]['id'],
            'nature_of_complaint' => config('constants.nature_of_complaint_barangay_electrician')[0]['id'],
            'sanction_type' => ElectricianComplaint::SANCTION_REPRIMAND,
            'status_of_complaint' => ElectricianComplaint::STATUS_ONGOING,
            'complainant_district_id' => $barangay->municipality->district_id,
            'complainant_municipality_id' => $barangay->municipality_id,
            'complainant_barangay_id' => $barangay->id,
        ]);
    }

    protected function createActivity(array $attributes = []): ElectricianActivity
    {
        return ElectricianActivity::create($attributes + [
            'activity_name' => 'Safety Seminar',
            'facilited_by' => 'ISD',
            'date_conducted_from' => '2026-12-01',
            'date_conducted_to' => '2026-12-01',
            'time_conducted_from' => '08:00',
            'time_conducted_to' => '12:00',
            'venue' => 'Main Office',
            'target_participants' => ElectricianActivity::ALL_DISTRICTS,
            'status' => 0,
        ]);
    }
}
