<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * GeminiService
 *
 * Responsible for calling the Gemini API to summarize document text.
 * Used by SummarizeDocumentJob (Commit 9) — never called directly from a controller,
 * because the HTTP request would hang while Gemini thinks.
 *
 * MOCK MODE:
 * If GEMINI_API_KEY is not set in .env, the service returns a realistic
 * fake summary. This lets you develop and test the full queue → SSE flow
 * locally without a real API key.
 */
class GeminiService
{
    private string $apiKey;
    private string $model;

    // The Gemini REST endpoint. {model} is replaced dynamically.
    private const API_URL = 'https://generativelanguage.googleapis.com/v1beta/models/{model}:generateContent';

    public function __construct()
    {
        // config('services.gemini.key') reads from config/services.php
        // which reads GEMINI_API_KEY from .env
        $this->apiKey = config('services.gemini.key', '');
        $this->model  = config('services.gemini.model', 'gemini-2.5-flash');
    }

    /**
     * Summarize a document body.
     *
     * @param  string $body  The full document text to summarize
     * @return string        The generated summary
     *
     * @throws RuntimeException  If the API call fails
     */
    public function summarize(string $body): string
    {
        // If no API key is configured, return a mock summary.
        // This means the entire background job, event, and SSE flow
        // can be tested without spending any API credits.
        if (empty($this->apiKey)) {
            return $this->mockSummary($body);
        }

        return $this->callGeminiApi($body);
    }

    /**
     * Make the actual HTTP request to the Gemini REST API.
     *
     * We use Laravel's Http facade — a clean wrapper around Guzzle.
     * It handles JSON encoding/decoding, timeouts, and error detection.
     */
    private function callGeminiApi(string $body): string
    {
        $url = str_replace('{model}', $this->model, self::API_URL);

        // Adaptive prompt: tailor instructions based on document length.
        // This prevents the model from over-explaining trivially short input.
        $wordCount = str_word_count(strip_tags(trim($body)));

        if ($wordCount <= 10) {
            $prompt = <<<PROMPT
Return a concise summary in 3 words or fewer.

Text: {$body}
PROMPT;
        } elseif ($wordCount <= 50) {
            $prompt = <<<PROMPT
Summarize the following text in one short sentence.
Keep it shorter than the original and do not add extra explanation.

Text: {$body}
PROMPT;
        } else {
            $prompt = <<<PROMPT
Summarize the following document in 2-3 concise sentences.

Rules:
- Focus only on the main ideas actually present in the text.
- Do not rewrite the document in a more formal style.
- Do not add information that is not present in the text.
- Keep the summary significantly shorter than the original.

Document: {$body}
PROMPT;
        }

        // Http::withQueryParameters() appends ?key=... to the URL.
        // Http::post() sends a JSON body and returns a Response object.
        // timeout(120) gives Gemini up to 2 minutes — long docs can be slow.
        $response = Http::withQueryParameters(['key' => $this->apiKey])
            ->timeout(120)
            ->post($url, [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                        ],
                    ],
                ],
                'generationConfig' => [
                    'temperature'     => 0.3,  // Lower = more factual, less creative
                    'maxOutputTokens' => 1024, // ~750 words max output
                ],
            ]);

        // failed() returns true for any 4xx or 5xx HTTP status code.
        if ($response->failed()) {
            $errorBody = $response->json('error.message', 'Unknown error');
            throw new RuntimeException("Gemini API error: {$errorBody}");
        }

        // Navigate the nested JSON response structure:
        // { candidates: [{ content: { parts: [{ text: "..." }] } }] }
        $text = $response->json('candidates.0.content.parts.0.text');

        if (empty($text)) {
            throw new RuntimeException('Gemini returned an empty response.');
        }

        return trim($text);
    }

    /**
     * Returns a deterministic mock summary for local development.
     * The word count from the real body is included so testers can
     * verify that the data flowed correctly through the job → listener chain.
     */
    private function mockSummary(string $body): string
    {
        $wordCount = str_word_count($body);
        $preview   = substr($body, 0, 100);

        return "📋 [MOCK SUMMARY — set GEMINI_API_KEY in .env for real summaries]\n\n" .
               "This document contains approximately {$wordCount} words. " .
               "It begins with: \"{$preview}...\"\n\n" .
               "In a production environment, this would be replaced with a real AI-generated " .
               "summary from the Gemini API (gemini-1.5-flash model). The full pipeline — " .
               "queue dispatch, background job, event firing, and SSE streaming — " .
               "is fully functional in this mock mode.";
    }
}
