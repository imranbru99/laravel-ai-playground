<?php

namespace App\Ai\Tools;

use DateTimeZone;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;
use Throwable;

/**
 * Safe current-time lookup demo tool (no shell, no network).
 */
class CurrentTimeTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Return the current date and time for a valid IANA timezone (defaults to UTC).';
    }

    public function handle(Request $request): Stringable|string
    {
        $timezone = trim((string) ($request['timezone'] ?? 'UTC')) ?: 'UTC';

        try {
            $tz = new DateTimeZone($timezone);
        } catch (Throwable) {
            $tz = new DateTimeZone('UTC');
            $timezone = 'UTC';
        }

        $now = now($tz);

        return (string) json_encode([
            'timezone' => $timezone,
            'iso8601' => $now->toIso8601String(),
            'formatted' => $now->format('Y-m-d H:i:s T'),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'timezone' => $schema->string()->description('Optional IANA timezone, e.g. UTC, Asia/Dhaka, America/New_York'),
        ];
    }
}
