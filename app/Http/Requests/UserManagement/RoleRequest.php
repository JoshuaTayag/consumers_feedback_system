<?php

namespace App\Http\Requests\UserManagement;

use App\Services\UserManagement\RoleService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

/** Create and edit a role. The Admin role's name and permissions are fixed, so they are not asked for. */
class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $editedRole = $this->route('role');

        if ($editedRole instanceof Role && RoleService::isAdminRole($editedRole)) {
            return [];
        }

        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->where('guard_name', 'web')->ignore($editedRole)],
            'permission' => ['required', 'array', 'min:1'],
            'permission.*' => ['integer', Rule::exists('permissions', 'id')],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'There is already a role with this name.',
            'permission.required' => 'Choose at least one permission.',
        ];
    }
}
