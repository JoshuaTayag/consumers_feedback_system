<?php

namespace App\Http\Requests\PowerHouse\DataManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a kWh meter type.
 */
class MeterTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'meter_brand' => ['required', 'string', 'max:255'],
            'meter_code' => ['required', 'string', 'max:255', Rule::unique('meter_types', 'meter_code')->ignore($this->route('meter_type'))],
            'meter_description' => ['required', 'string', 'max:255'],
            'meter_type' => ['required', 'string', 'max:255'],
        ];
    }
}
