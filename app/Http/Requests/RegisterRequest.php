<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    /**
     * authorize() controls who is allowed to make this request.
     * Return true = anyone can register (it's a public endpoint).
     * If this returned false, Laravel would automatically return a 403 Forbidden.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules applied before the controller method runs.
     * If any rule fails, Laravel automatically returns a 422 Unprocessable Entity
     * with a JSON errors object — no manual if-statements needed.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            // required      → field must be present and not empty
            // string        → must be a string type
            // max:255       → max 255 characters (matches DB column length)
            'name'     => 'required|string|max:255',

            // email         → must be a valid email format
            // unique:users  → must not already exist in the users table
            //                 (prevents duplicate accounts)
            'email'    => 'required|email|unique:users,email',

            // min:8         → minimum 8 characters for security
            // confirmed     → Laravel looks for a matching 'password_confirmation'
            //                 field in the request and checks they match.
            //                 Request must include both:
            //                   "password": "secret123"
            //                   "password_confirmation": "secret123"
            'password' => 'required|string|min:8|confirmed',
        ];
    }

    /**
     * Custom error messages (optional but user-friendly).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique'             => 'An account with this email already exists.',
            'password.confirmed'       => 'Password confirmation does not match.',
            'password.min'             => 'Password must be at least 8 characters.',
        ];
    }
}
