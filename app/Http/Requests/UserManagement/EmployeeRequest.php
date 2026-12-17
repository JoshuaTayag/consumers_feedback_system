<?php

namespace App\Http\Requests\UserManagement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Create and edit an employee. The signature is required when creating and optional when editing. */
class EmployeeRequest extends FormRequest
{
    public const MAX_SIGNATURE_KILOBYTES = 2048;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $editedEmployee = $this->route('employee');

        return [
            'user_id' => ['required', 'integer', Rule::exists('users', 'id'), Rule::unique('employees', 'user_id')->ignore($editedEmployee)],
            'prefix' => ['nullable', 'string', 'max:50'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'suffix' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:255'],
            'signature_path' => [$editedEmployee ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,gif', 'max:'.self::MAX_SIGNATURE_KILOBYTES],
        ];
    }

    public function attributes(): array
    {
        return [
            'user_id' => 'login',
            'signature_path' => 'signature',
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.unique' => 'This login is already linked to another employee.',
        ];
    }
}
