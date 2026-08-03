<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDocumentRequest extends FormRequest
{
    /**
     * Authorization is handled by DocumentPolicy in the controller.
     * Returning true here means we let the policy decide, not this class.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Update rules use 'sometimes' — this means the rule only runs
     * IF the field is present in the request.
     *
     * This allows partial updates (PATCH semantics):
     *   - Send only 'title'  → only title is updated
     *   - Send only 'body'   → only body is updated, re-queuing summarization
     *   - Send both          → both updated
     *
     * Without 'sometimes', a PATCH request without 'title' would fail
     * because 'required' would complain it's missing.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => 'sometimes|string|max:255',

            'body'  => [
                'sometimes',
                'string',

                // Same 5,000-word limit as StoreDocumentRequest.
                // Applied on update too — users can't sneak a long body in via editing.
                function (string $attribute, mixed $value, \Closure $fail) {
                    $wordCount = str_word_count(trim($value));

                    if ($wordCount > 5000) {
                        $fail(
                            "The document body must not exceed 5,000 words. " .
                            "Your document contains {$wordCount} words."
                        );
                    }
                },
            ],
        ];
    }
}
