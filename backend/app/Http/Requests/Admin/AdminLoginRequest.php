<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates credentials submitted to the admin portal login form.
 */
class AdminLoginRequest extends FormRequest
{
    /**
     * Allow any unauthenticated guest to submit the login form.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for admin sign-in.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ];
    }
}
