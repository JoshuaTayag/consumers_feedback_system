<?php

namespace App\Http\Requests\DataManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a Municipality.
 * Access is checked by the controller's permission middleware.
 */
class MunicipalityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'municipality_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('municipalities', 'municipality_name')->ignore($this->route('municipality')),
            ],
            'district_id' => [
                'required',
                'integer',
                Rule::exists('districts', 'id'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'district_id' => 'district',
        ];
    }
}
