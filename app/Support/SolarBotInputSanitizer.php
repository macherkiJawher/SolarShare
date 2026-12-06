<?php

namespace App\Support;

class SolarBotInputSanitizer
{
    public function redact(string $text): string
    {
        $text = preg_replace('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', '[email masqué]', $text) ?? $text;
        $text = preg_replace('/\b(?:bearer\s+)[A-Z0-9._~+\/=-]+/i', 'Bearer [secret masqué]', $text) ?? $text;
        $text = preg_replace('/\b(password|passphrase|api[_ -]?key|token|secret)\s*[:=]\s*\S+/i', '$1=[secret masqué]', $text) ?? $text;

        return preg_replace('/(?<!\w)\+?\d[\d\s().-]{7,}\d(?!\w)/u', '[numéro masqué]', $text) ?? $text;
    }
}
