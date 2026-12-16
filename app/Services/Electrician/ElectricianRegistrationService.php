<?php

namespace App\Services\Electrician;

use App\Models\Electrician;
use Illuminate\Support\Facades\DB;

/** Saves an electrician's application together with their address, account and schools. */
class ElectricianRegistrationService
{
    /** Form field => column on barangay_electricians. */
    private const PERSONAL_FIELDS = [
        'first_name' => 'first_name',
        'middle_name' => 'middle_name',
        'last_name' => 'last_name',
        'name_ext' => 'name_ext',
        'sex' => 'sex',
        'civil_status' => 'civil_status',
        'date_of_birth' => 'date_of_birth',
        'email_address' => 'email_address',
        'facebook_account' => 'fb_account',
        'spouse_first_name' => 'spouse_first_name',
        'spouse_middle_name' => 'spouse_middle_name',
        'spouse_last_name' => 'spouse_last_name',
        'type_of_id' => 'valid_id_type',
        'valid_id_no' => 'valid_id_number',
        'contact_no' => 'primary_contact_no',
        'contact_no_ext' => 'secondary_contact_no',
        'application_type' => 'application_type',
        'application_status' => 'application_status',
        'remarks' => 'remarks',
    ];

    /** Checkbox => [form field => column]; the columns are cleared when the box is not ticked. */
    private const LICENSE_FIELDS = [
        'has_tesda' => [
            'course_title' => 'tesda_course_title',
            'name_of_school' => 'tesda_name_of_school',
            'certificate_no' => 'tesda_national_certificate_no',
            'tesda_date_issued' => 'tesda_date_issued',
            'tesda_validity' => 'tesda_valid_until_date',
        ],
        'has_rme' => [
            'rme_license_no' => 'rme_license_no',
            'rme_license_issued_on' => 'rme_issued_on',
            'rme_license_issued_at' => 'rme_issued_at',
            'rme_validity' => 'rme_valid_until',
        ],
        'has_ree' => [
            'ree_license_no' => 'ree_license_no',
            'ree_license_issued_on' => 'ree_issued_on',
            'ree_license_issued_at' => 'ree_issued_at',
            'ree_validity' => 'ree_valid_until',
        ],
    ];

    public function create(array $validated, int $createdByUserId): Electrician
    {
        return DB::transaction(function () use ($validated, $createdByUserId) {
            $electrician = new Electrician($this->electricianAttributes($validated));
            $electrician->created_by = $createdByUserId;
            $electrician->save();

            $this->saveRelatedRecords($electrician, $validated);

            return $electrician;
        });
    }

    public function update(Electrician $electrician, array $validated): Electrician
    {
        return DB::transaction(function () use ($electrician, $validated) {
            $electrician->update($this->electricianAttributes($validated));

            $this->saveRelatedRecords($electrician, $validated);

            return $electrician;
        });
    }

    private function electricianAttributes(array $validated): array
    {
        $attributes = [];

        foreach (self::PERSONAL_FIELDS as $fieldName => $columnName) {
            $attributes[$columnName] = $validated[$fieldName] ?? null;
        }

        foreach (self::LICENSE_FIELDS as $checkboxName => $licenseFields) {
            $hasLicense = (bool) ($validated[$checkboxName] ?? false);

            foreach ($licenseFields as $fieldName => $columnName) {
                $attributes[$columnName] = $hasLicense ? ($validated[$fieldName] ?? null) : null;
            }
        }

        $applicationStatus = (int) $validated['application_status'];
        $attributes['date_of_application'] = $applicationStatus === Electrician::STATUS_APPROVED ? $validated['date_of_application'] : null;
        $attributes['application_status_remarks'] = $applicationStatus === Electrician::STATUS_DISAPPROVED ? $validated['application_remarks'] : null;

        return $attributes;
    }

    private function saveRelatedRecords(Electrician $electrician, array $validated): void
    {
        $electrician->address()->updateOrCreate([], [
            'house_no_sitio_purok_street' => $validated['house_no_zone_purok_sitio'] ?? null,
            'district_id' => $validated['district'],
            'municipality_id' => $validated['municipality'],
            'barangay_id' => $validated['barangay'] ?? null,
            'postal_code' => $validated['postal_code'] ?? null,
        ]);

        $electrician->accountDetail()->updateOrCreate([], [
            'membership_or' => $validated['membership_or'],
            'membership_date' => $validated['membership_date'],
            'account_no' => $validated['electric_service_details'],
            'account_name' => 'NONE',
        ]);

        $electrician->educationalBackgrounds()->delete();

        foreach ($validated['educational_backgrounds'] ?? [] as $educationalBackground) {
            $electrician->educationalBackgrounds()->create([
                'educational_stage' => $educationalBackground['educational_stage'],
                'name_of_school' => $educationalBackground['name_of_school'],
                'degree_recieved' => $educationalBackground['degree_received'] ?? null,
                'year_graduated' => $educationalBackground['year_graduated'],
            ]);
        }
    }
}
