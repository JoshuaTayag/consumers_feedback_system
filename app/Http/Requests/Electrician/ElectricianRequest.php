<?php

namespace App\Http\Requests\Electrician;

use App\Models\Electrician;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ElectricianRequest extends FormRequest
{
    private const MOBILE_NUMBER = 'regex:/^09\d{9}$/';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $optionalText = ['nullable', 'string', 'max:255'];

        return [
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => $optionalText,
            'last_name' => ['required', 'string', 'max:255'],
            'name_ext' => ['nullable', 'string', 'max:20'],
            'sex' => ['required', Rule::in(array_keys(Electrician::SEX_LABELS))],
            'civil_status' => ['required', Rule::in(collect(config('constants.civil_status'))->pluck('id'))],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'email_address' => ['nullable', 'email', 'max:255'],
            'facebook_account' => $optionalText,
            'spouse_first_name' => $optionalText,
            'spouse_middle_name' => $optionalText,
            'spouse_last_name' => $optionalText,
            'type_of_id' => ['required', Rule::in(collect(config('constants.valid_id'))->pluck('id'))],
            'valid_id_no' => ['required', 'string', 'max:255'],
            'contact_no' => ['required', self::MOBILE_NUMBER],
            'contact_no_ext' => ['nullable', self::MOBILE_NUMBER],

            'application_type' => ['required', Rule::in(array_keys(Electrician::TYPE_LABELS))],
            'application_status' => ['required', Rule::in(array_keys(Electrician::STATUS_LABELS))],
            'date_of_application' => ['nullable', 'required_if:application_status,'.Electrician::STATUS_APPROVED, 'date', 'before_or_equal:today'],
            'application_remarks' => ['nullable', 'required_if:application_status,'.Electrician::STATUS_DISAPPROVED, 'string', 'max:255'],

            'district' => ['required', 'integer', Rule::exists('districts', 'id')],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('district_id', $this->input('district'))],
            'barangay' => ['nullable', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))],
            'house_no_zone_purok_sitio' => $optionalText,
            'postal_code' => ['required', 'digits_between:3,6'],

            'electric_service_details' => ['required', 'string', 'max:50'],
            'membership_or' => ['required', 'string', 'max:255'],
            'membership_date' => ['required', 'date'],

            'educational_backgrounds' => ['nullable', 'array'],
            'educational_backgrounds.*.educational_stage' => ['required', Rule::in(collect(config('constants.educational_background'))->pluck('id'))],
            'educational_backgrounds.*.name_of_school' => ['required', 'string', 'max:255'],
            'educational_backgrounds.*.degree_received' => $optionalText,
            'educational_backgrounds.*.year_graduated' => ['required', 'digits:4'],

            'has_tesda' => ['nullable', 'boolean'],
            'course_title' => ['nullable', 'required_if:has_tesda,1', 'string', 'max:255'],
            'name_of_school' => $optionalText,
            'certificate_no' => ['nullable', 'required_if:has_tesda,1', 'string', 'max:255'],
            'tesda_date_issued' => ['nullable', 'date'],
            'tesda_validity' => ['nullable', 'date'],

            'has_rme' => ['nullable', 'boolean'],
            'rme_license_no' => ['nullable', 'required_if:has_rme,1', 'string', 'max:255'],
            'rme_license_issued_on' => ['nullable', 'date'],
            'rme_license_issued_at' => $optionalText,
            'rme_validity' => ['nullable', 'date'],

            'has_ree' => ['nullable', 'boolean'],
            'ree_license_no' => ['nullable', 'required_if:has_ree,1', 'string', 'max:255'],
            'ree_license_issued_on' => ['nullable', 'date'],
            'ree_license_issued_at' => $optionalText,
            'ree_validity' => ['nullable', 'date'],

            'remarks' => $optionalText,
        ];
    }

    public function messages(): array
    {
        return [
            'contact_no.regex' => 'The contact no. must be an 11-digit mobile number starting with 09.',
            'contact_no_ext.regex' => 'The second contact no. must be an 11-digit mobile number starting with 09.',
            'date_of_application.required_if' => 'The date of application is required when the application is approved.',
            'application_remarks.required_if' => 'Please give the reason why the application is disapproved.',
            'municipality.exists' => 'The municipality does not belong to the selected district.',
            'barangay.exists' => 'The barangay does not belong to the selected municipality.',
            'electric_service_details.required' => 'Please select the electrician\'s electric service account.',
            'educational_backgrounds.*.year_graduated.digits' => 'The year graduated must be a 4-digit year.',
        ];
    }
}
