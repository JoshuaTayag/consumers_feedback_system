<?php

namespace App\Http\Requests\DataManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a Feeder. Access is checked by the controller's permission middleware.
 */
class FeederRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'area_id' => [
                'required',
                'integer',
                Rule::exists('areas', 'id')->whereNull('deleted_at'),
            ],
            'feeder_name' => ['required', 'string', 'max:255'],
            'coverage_name' => ['required', 'string', 'max:255'],
        ];
    }

    public function attributes(): array
    {
        return [
            'area_id' => 'area',
        ];
    }
}
