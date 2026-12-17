<?php

namespace App\Ai\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Tools\Request;
use Stringable;

/**
 * Safe, pure-PHP arithmetic calculator demo tool (no eval, no shell, no external I/O).
 */
class CalculatorTool implements Tool
{
    public function description(): Stringable|string
    {
        return 'Perform basic arithmetic (add, subtract, multiply, divide) on two numbers safely.';
    }

    public function handle(Request $request): Stringable|string
    {
        $a = (float) ($request['a'] ?? 0);
        $b = (float) ($request['b'] ?? 0);
        $operation = strtolower(trim((string) ($request['operation'] ?? 'add')));

        if ($operation === 'divide' && $b == 0.0) {
            return (string) json_encode(['error' => 'Cannot divide by zero.']);
        }

        $result = match ($operation) {
            'add', '+' => $a + $b,
            'subtract', '-' => $a - $b,
            'multiply', '*' => $a * $b,
            'divide', '/' => $a / $b,
            default => null,
        };

        if ($result === null) {
            return (string) json_encode(['error' => "Unsupported operation [{$operation}]. Use add, subtract, multiply, or divide."]);
        }

        return (string) json_encode([
            'operation' => $operation,
            'a' => $a,
            'b' => $b,
            'result' => round($result, 6),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'operation' => $schema->string()->description('One of: add, subtract, multiply, divide')->required(),
            'a' => $schema->number()->description('First number')->required(),
            'b' => $schema->number()->description('Second number')->required(),
        ];
    }
}
