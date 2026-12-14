<?php

namespace App\Http\Requests\ChangeMeter;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a change meter contractor (crew member).
 */
class ChangeMeterContractorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:500'],
            'mobile_number' => ['nullable', 'regex:/^((09))[0-9]{9}/', 'digits:11'],
            'user_id' => [
                'nullable',
                Rule::exists('users', 'id'),
                Rule::unique('change_meter_contractors', 'user_id')->ignore($this->route('change_meter_contractor'))->whereNull('deleted_at'),
            ],
            'team_leader_id' => ['nullable', Rule::exists('change_meter_lead_contractors', 'id')->whereNull('deleted_at')],
            'status' => ['required', Rule::in(array_column(config('constants.contractor_status'), 'id'))],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'This login is already linked to another contractor.',
        ];
    }
}
