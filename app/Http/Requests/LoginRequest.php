<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    /**
     * Anyone can attempt to log in — return true.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Login only needs to confirm both fields are present and properly formatted.
     * Checking whether the credentials are *correct* is the controller's job
     * (using Auth::attempt). This class only validates the shape of the input.
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'email'    => 'required|email',
            'password' => 'required|string',
        ];
    }
}
