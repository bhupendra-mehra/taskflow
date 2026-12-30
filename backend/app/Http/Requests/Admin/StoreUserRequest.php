<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Validates administrator requests to create a new user account.
 */
class StoreUserRequest extends FormRequest
{
    /**
     * Only authenticated administrators may create user accounts.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    /**
     * Validation rules for user creation, enforcing unique emails and strong passwords.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', Rule::in([User::ROLE_USER, User::ROLE_ADMIN])],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
