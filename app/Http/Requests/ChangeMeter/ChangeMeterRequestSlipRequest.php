<?php

namespace App\Http\Requests\ChangeMeter;

use App\Services\ChangeMeter\SlipAccountAvailability;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a change meter request slip.
 * The account number is only set when creating.
 */
class ChangeMeterRequestSlipRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'contact_no' => ['nullable', 'regex:/^((09))[0-9]{9}/', 'digits:11'],
            'municipality_id' => ['required', 'integer', Rule::exists('municipalities', 'id')->whereNull('deleted_at')],
            'barangay_id' => [
                'required',
                'integer',
                Rule::exists('barangays', 'id')->where('municipality_id', $this->input('municipality_id'))->whereNull('deleted_at'),
            ],
            'sitio' => ['required', 'string', 'max:255'],
            'landmark' => ['nullable', 'string', 'max:255'],
            'meter_no' => ['required', 'string', 'max:255'],
            'reading' => ['nullable', 'string', 'max:255'],
            'requested_by' => ['required', 'string', 'max:255'],
            'damage_cause' => ['required', 'string', Rule::exists('kwh_meter_damage_cause_types', 'name')->whereNull('deleted_at')],
        ];

        if ($this->isMethod('post')) {
            $rules['account_number'] = ['required', 'string', 'max:255', $this->accountNumberIsAvailable()];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'barangay_id.exists' => 'The selected barangay does not belong to the selected municipality.',
        ];
    }

    /**
     * Slip attributes, with the damage cause stored as the reason for change meter.
     */
    public function slipAttributes(): array
    {
        $slipAttributes = $this->safe()->except('damage_cause');
        $slipAttributes['reason_for_change_meter'] = $this->validated('damage_cause');

        return $slipAttributes;
    }

    private function accountNumberIsAvailable(): Closure
    {
        return function (string $attribute, mixed $accountNumber, Closure $fail) {
            $blockingReason = app(SlipAccountAvailability::class)->blockingReason((string) $accountNumber);

            if ($blockingReason !== null) {
                $fail($blockingReason);
            }
        };
    }
}
