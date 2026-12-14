<?php

namespace App\Http\Requests\DataManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a Barangay.
 * Access is checked by the controller's permission middleware.
 */
class BarangayRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'barangay_name' => ['required', 'string', 'max:255'],
            'municipality_id' => [
                'required',
                'integer',
                Rule::exists('municipalities', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'municipality_id' => 'municipality',
        ];
    }
}
