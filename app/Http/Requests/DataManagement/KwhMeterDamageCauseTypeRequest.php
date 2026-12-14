<?php

namespace App\Http\Requests\DataManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a Kwh Meter Damage Cause Type.
 * Access is checked by the controller's permission middleware.
 */
class KwhMeterDamageCauseTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('kwh_meter_damage_cause_types', 'name')->ignore($this->route('kwh_meter_damage_cause_type')),
            ],
            'description' => ['required', 'string', 'max:255'],
        ];
    }
}
