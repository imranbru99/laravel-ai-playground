<?php

namespace App\Services\Templates;

class PromptTemplateRenderer
{
    /**
     * Extract unique {{variable}} placeholder names in order of appearance.
     *
     * @return list<string>
     */
    public static function extractVariables(string $body): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $body, $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * Render a template body by substituting {{variable}} placeholders with user values.
     *
     * @param  array<string, string>  $values
     */
    public static function render(string $body, array $values): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/',
            function (array $match) use ($values): string {
                $key = $match[1];
                $replacement = trim((string) ($values[$key] ?? ''));

                return $replacement !== '' ? $replacement : $match[0];
            },
            $body
        );
    }
}
