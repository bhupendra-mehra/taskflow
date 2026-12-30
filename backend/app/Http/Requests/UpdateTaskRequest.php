<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates data for updating a task. Every field is optional, so the client can send only what changes.
 */
class UpdateTaskRequest extends FormRequest
{
    /**
     * Authentication and ownership are checked elsewhere, so this returns true.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for partial updates.
     *
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['sometimes', 'nullable', 'string'],
            'status' => ['sometimes', 'in:pending,in_progress,completed'],
            'due_date' => ['sometimes', 'nullable', 'date'],
        ];
    }
}

