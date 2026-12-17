<?php

namespace App\Ai\Schemas;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;

class DynamicSchemaBuilder
{
    /**
     * Build Laravel JsonSchema fields from a visual schema definition.
     *
     * Expected shape:
     * [
     *   'fields' => [
     *     ['name' => 'summary', 'type' => 'string', 'description' => '...', 'required' => true],
     *     ...
     *   ]
     * ]
     *
     * @param  array<string, mixed>  $definition
     * @return array<string, Type>
     */
    public static function build(JsonSchema $schema, array $definition): array
    {
        $fields = is_array($definition['fields'] ?? null) ? $definition['fields'] : [];
        $result = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));

            if ($name === '' || ! preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $name)) {
                continue;
            }

            $type = (string) ($field['type'] ?? 'string');
            $description = trim((string) ($field['description'] ?? ''));
            $required = (bool) ($field['required'] ?? true);

            $schemaType = match ($type) {
                'integer' => $schema->integer(),
                'number' => $schema->number(),
                'boolean' => $schema->boolean(),
                'array' => $schema->array()->items($schema->string()),
                default => $schema->string(),
            };

            if ($description !== '') {
                $schemaType->description($description);
            }

            if ($required) {
                $schemaType->required();
            }

            $result[$name] = $schemaType;
        }

        if ($result === []) {
            $result['result'] = $schema->string()->description('Structured result')->required();
        }

        return $result;
    }

    /**
     * Validate a decoded JSON payload against the same visual schema definition.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $definition
     * @return list<string>
     */
    public static function validatePayload(array $payload, array $definition): array
    {
        $errors = [];
        $fields = is_array($definition['fields'] ?? null) ? $definition['fields'] : [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $name = trim((string) ($field['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $required = (bool) ($field['required'] ?? true);
            $type = (string) ($field['type'] ?? 'string');

            if (! array_key_exists($name, $payload) || $payload[$name] === null) {
                if ($required) {
                    $errors[] = "Missing required field [{$name}].";
                }

                continue;
            }

            $value = $payload[$name];

            $validType = match ($type) {
                'integer' => is_int($value),
                'number' => is_int($value) || is_float($value),
                'boolean' => is_bool($value),
                'array' => is_array($value) && array_is_list($value),
                default => is_string($value),
            };

            if (! $validType) {
                $errors[] = "Field [{$name}] must be of type {$type}.";
            }
        }

        return $errors;
    }
}
