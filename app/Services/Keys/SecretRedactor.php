<?php

namespace App\Services\Keys;

use SensitiveParameter;

class SecretRedactor
{
    /**
     * Redact known secret patterns and any explicit secret value from a string.
     */
    public static function redact(string $text, #[SensitiveParameter] ?string $secret = null): string
    {
        $sanitized = $text;

        if ($secret !== null && strlen($secret) >= 6) {
            $sanitized = str_replace($secret, '[REDACTED]', $sanitized);
        }

        $patterns = [
            '/sk-[A-Za-z0-9_\-]{12,}/',
            '/AIza[0-9A-Za-z_\-]{20,}/',
            '/Bearer\s+[A-Za-z0-9_\-\.]{12,}/i',
            '/x-api-key["\']?\s*[:=]\s*["\']?[A-Za-z0-9_\-]{10,}/i',
        ];

        foreach ($patterns as $pattern) {
            $sanitized = preg_replace($pattern, '[REDACTED]', $sanitized) ?? $sanitized;
        }

        return $sanitized;
    }

    /**
     * Recursively redact secret keys and values from an array payload.
     *
     * @param  array<mixed>  $payload
     * @return array<mixed>
     */
    public static function redactArray(array $payload, #[SensitiveParameter] ?string $secret = null): array
    {
        $sensitiveKeys = ['key', 'api_key', 'apikey', 'authorization', 'x-api-key', 'secret', 'token', 'password'];
        $clean = [];

        foreach ($payload as $k => $value) {
            $lowerKey = is_string($k) ? strtolower($k) : '';

            if ($lowerKey !== '' && in_array($lowerKey, $sensitiveKeys, true)) {
                $clean[$k] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $clean[$k] = self::redactArray($value, $secret);
            } elseif (is_string($value)) {
                $clean[$k] = self::redact($value, $secret);
            } else {
                $clean[$k] = $value;
            }
        }

        return $clean;
    }
}
