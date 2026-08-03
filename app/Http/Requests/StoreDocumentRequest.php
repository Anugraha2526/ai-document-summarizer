<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    /**
     * Any authenticated user can submit a document.
     * The auth:sanctum middleware on the route already ensures
     * the user is logged in before we even get here.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => 'required|string|max:255',

            // The body requires two checks:
            // 1. Standard: required, must be a string
            // 2. Custom closure: must not exceed 5,000 words
            'body'  => [
                'required',
                'string',

                // Custom closure rule — runs after the basic rules pass.
                // $attribute = 'body', $value = the submitted text, $fail = callback to trigger failure.
                function (string $attribute, mixed $value, \Closure $fail) {
                    // str_word_count() counts whitespace-delimited words.
                    // We use it on the trimmed value to avoid counting leading/trailing spaces.
                    $wordCount = str_word_count(trim($value));

                    if ($wordCount > 5000) {
                        // Calling $fail() marks this field as invalid.
                        // The message appears in the standard Laravel validation errors JSON.
                        $fail(
                            "The document body must not exceed 5,000 words. " .
                            "Your document contains {$wordCount} words."
                        );
                    }
                },
            ],
        ];
    }

    /**
     * Custom error messages for standard rules.
     * The word-limit message is defined inline in the closure above.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'A document title is required.',
            'body.required'  => 'Document body cannot be empty.',
        ];
    }
}
