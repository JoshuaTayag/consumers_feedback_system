<?php

namespace App\Http\Requests\PowerHouse\DataManagement;

use App\Models\DataManagement\Structure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates creating and updating a structure's details (its items are edited separately).
 */
class StructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'structure_code' => ['required', 'string', 'max:255', Rule::unique('structures', 'structure_code')->ignore($this->route('structure'))],
            'status' => ['required', Rule::in([Structure::STATUS_ACTIVE, Structure::STATUS_INACTIVE])],
            'remarks' => ['nullable', 'string', 'max:255'],
        ];
    }
}
