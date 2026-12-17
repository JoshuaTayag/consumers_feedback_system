<?php

namespace App\Http\Requests\UserManagement;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Create and edit a login. The password is optional when editing; roles are skipped when you edit yourself. */
class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $editedUser = $this->route('user');
        $isEditingSelf = $editedUser instanceof User && $editedUser->is($this->user());

        return [
            'name' => ['required', 'string', 'max:255'],
            // Deactivated users keep their email, so it is checked against them too.
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($editedUser)],
            'password' => [$editedUser ? 'nullable' : 'required', 'string', 'confirmed', Password::min(8)],
            'roles' => [$isEditingSelf ? 'nullable' : 'required', 'array', 'min:1'],
            'roles.*' => ['string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
        ];
    }

    public function attributes(): array
    {
        return [
            'roles' => 'role',
            'roles.*' => 'role',
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'This email is already used by another user (it may be deactivated).',
            'roles.required' => 'Choose at least one role.',
        ];
    }
}
