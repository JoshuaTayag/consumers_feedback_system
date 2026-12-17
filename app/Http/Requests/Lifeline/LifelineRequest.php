<?php

namespace App\Http\Requests\Lifeline;

use App\Models\Lifeline;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Lifeline application form, for both 4Ps and non-4Ps applicants. The account number
 * is chosen when the application is created and cannot be changed afterwards.
 */
class LifelineRequest extends FormRequest
{
    private const MOBILE_NUMBER = 'regex:/^09\d{9}$/';

    private const EARLIEST_DATE_OF_APPLICATION = '2023-01-01';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('annual_income')) {
            $this->merge(['annual_income' => str_replace([',', ' '], '', (string) $this->input('annual_income'))]);
        }
    }

    public function rules(): array
    {
        $optionalText = ['nullable', 'string', 'max:255'];
        $isFourPs = $this->input('applicant_type') === Lifeline::TYPE_FOUR_PS;
        $isNonFourPs = $this->input('applicant_type') === Lifeline::TYPE_NON_FOUR_PS;

        $rules = [
            'applicant_type' => ['required', Rule::in(array_keys(Lifeline::TYPE_LABELS))],

            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => $optionalText,
            'last_name' => ['required', 'string', 'max:255'],
            'maiden_name' => $optionalText,
            'contact_no' => ['nullable', self::MOBILE_NUMBER],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'marital_status' => ['required', Rule::in(collect(config('constants.civil_status'))->pluck('id'))],

            'house_no_zone_purok_sitio' => $optionalText,
            'street' => $optionalText,
            'district' => ['required', 'integer', Rule::exists('districts', 'id')],
            'municipality' => ['required', 'integer', Rule::exists('municipalities', 'id')->where('district_id', $this->input('district'))],
            'barangay' => ['nullable', 'integer', Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality'))],
            'postal_code' => ['required', 'digits_between:3,6'],

            'ownership' => ['required', Rule::in(collect(config('constants.ownership'))->pluck('id'))],
            'type_of_id' => ['required', Rule::in(collect(config('constants.valid_id'))->pluck('id'))],
            'id_no' => ['required', 'string', 'max:255', $this->uniqueAmongApplications('valid_id_no')],
            'date_of_application' => ['required', 'date', 'after_or_equal:'.self::EARLIEST_DATE_OF_APPLICATION, 'after:date_of_birth', 'before_or_equal:today'],

            'household_id_no' => $isFourPs
                ? ['required', 'string', 'max:255', $this->uniqueAmongApplications('pppp_id')]
                : ['nullable'],
            'swdo_certificate_no' => $isNonFourPs
                ? ['required', 'string', 'max:255', $this->uniqueAmongApplications('swdo_certificate_no')]
                : ['nullable'],
            'annual_income' => $isNonFourPs ? ['required', 'numeric', 'min:0', 'max:99999999'] : ['nullable'],
            'validity_period_from' => $isNonFourPs ? ['required', 'date'] : ['nullable'],
            'validity_period_to' => $isNonFourPs ? ['required', 'date', 'after_or_equal:validity_period_from'] : ['nullable'],

            'representative_id_no' => $optionalText,
            'representative_fullname' => $optionalText,
            'remarks' => $optionalText,
        ];

        if ($this->isCreating()) {
            $rules['electric_service_details'] = ['required', 'string', 'max:50', $this->accountWithoutOpenApplication()];
        }

        return $rules;
    }

    public function attributes(): array
    {
        return [
            'electric_service_details' => 'account',
            'type_of_id' => 'type of valid ID',
            'id_no' => 'valid ID no.',
            'household_id_no' => '4Ps household ID no.',
            'swdo_certificate_no' => 'SWDO certificate no.',
            'representative_fullname' => 'representative full name',
            'contact_no' => 'contact no.',
        ];
    }

    public function messages(): array
    {
        return [
            'contact_no.regex' => 'The contact no. must be an 11-digit mobile number starting with 09.',
            'date_of_application.after_or_equal' => 'The date of application must be on or after January 1, 2023.',
            'date_of_application.after' => 'The date of application must be after the date of birth.',
        ];
    }

    /** Column values for the lifelines table. The applicant type decides which group is kept. */
    public function applicationAttributes(): array
    {
        $isFourPs = $this->validated('applicant_type') === Lifeline::TYPE_FOUR_PS;

        $attributes = [
            'first_name' => $this->validated('first_name'),
            'middle_name' => $this->validated('middle_name'),
            'last_name' => $this->validated('last_name'),
            'maiden_name' => $this->validated('maiden_name'),
            'contact_no' => $this->validated('contact_no'),
            'date_of_birth' => $this->validated('date_of_birth'),
            'marital_status' => $this->validated('marital_status'),
            'house_no_zone_purok_sitio' => $this->validated('house_no_zone_purok_sitio'),
            'street' => $this->validated('street'),
            'district_id' => $this->validated('district'),
            'municipality_id' => $this->validated('municipality'),
            'barangay_id' => $this->validated('barangay'),
            'postal_code' => $this->validated('postal_code'),
            'ownership' => $this->validated('ownership'),
            'valid_id_type' => $this->validated('type_of_id'),
            'valid_id_no' => $this->validated('id_no'),
            'date_of_application' => $this->validated('date_of_application'),
            'pppp_id' => $isFourPs ? $this->validated('household_id_no') : null,
            'swdo_certificate_no' => $isFourPs ? null : $this->validated('swdo_certificate_no'),
            'annual_income' => $isFourPs ? null : $this->formattedIncome((float) $this->validated('annual_income')),
            'validity_period_from' => $isFourPs ? null : $this->validated('validity_period_from'),
            'validity_period_to' => $isFourPs ? null : $this->validated('validity_period_to'),
            'representative_id_no' => $this->validated('representative_id_no'),
            'representative_full_name' => $this->validated('representative_fullname'),
            'remarks' => $this->validated('remarks'),
        ];

        if ($this->isCreating()) {
            $attributes['account_no'] = trim($this->validated('electric_service_details'));
        }

        return $attributes;
    }

    /** Saved with thousands separators, as before: "120,000" or "120,000.50". */
    private function formattedIncome(float $annualIncome): string
    {
        return number_format($annualIncome, floor($annualIncome) === $annualIncome ? 0 : 2);
    }

    private function isCreating(): bool
    {
        return $this->route('lifeline') === null;
    }

    /** Unique among applications that are not deleted, ignoring the one being edited. */
    private function uniqueAmongApplications(string $column): Unique
    {
        return Rule::unique('lifelines', $column)
            ->ignore($this->route('lifeline'))
            ->whereNull('deleted_at');
    }

    /** An account may apply again only after its previous application was un-tagged or deleted. */
    private function accountWithoutOpenApplication(): Closure
    {
        return function (string $attribute, mixed $accountNumber, Closure $fail) {
            $openApplication = Lifeline::query()
                ->blockingAccount()
                ->where('account_no', trim((string) $accountNumber))
                ->first();

            if ($openApplication !== null) {
                $fail("Account {$accountNumber} already has a {$openApplication->statusLabel()['label']} lifeline application ({$openApplication->control_no}).");
            }
        };
    }
}
