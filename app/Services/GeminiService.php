<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiService
{
    /**
     * @param  array<int, array{role: string, parts: array<int, array{text: string}>}>  $contents
     */
    public function generate(string $systemInstruction, array $contents): ?string
    {
        $apiKey = config('services.gemini.api_key');

        if (! is_string($apiKey) || trim($apiKey) === '') {
            return null;
        }

        $model = (string) config('services.gemini.model', 'gemini-2.5-flash');
        $timeout = max(1, min((int) config('services.gemini.timeout', 30), 60));
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/'
            .rawurlencode($model)
            .':generateContent';

        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->acceptJson()
                ->connectTimeout(min($timeout, 10))
                ->timeout($timeout)
                ->post($url, [
                    'system_instruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 700,
                    ],
                ]);
        } catch (ConnectionException) {
            Log::warning('SolarBot Gemini connection failed.');

            return null;
        }

        if (! $response->successful()) {
            Log::warning('SolarBot Gemini request failed.', ['status' => $response->status()]);

            return null;
        }

        $text = $response->json('candidates.0.content.parts.0.text');

        if (! is_string($text) || trim($text) === '') {
            Log::warning('SolarBot Gemini returned an invalid response.');

            return null;
        }

        return mb_substr(trim($text), 0, 8000);
    }
}
