<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates data for creating a task.
 *
 * Laravel runs this before the controller method, so invalid input never reaches
 * your code. Failed validation returns a 422 response with error messages.
 */
class StoreTaskRequest extends FormRequest
{
    /**
     * Determine whether the user may make this request.
     * Authentication is enforced by the auth:sanctum middleware, so this returns true.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for the incoming request.
     *
     * @return array<string, array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['sometimes', 'in:pending,in_progress,completed'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
        ];
    }
}

