<?php

namespace App\Ai\Agents;

use App\Ai\Schemas\DynamicSchemaBuilder;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;

class StructuredPlaygroundAgent extends PlaygroundAgent implements HasStructuredOutput
{
    /**
     * @param  array<string, mixed>  $schemaDefinition
     * @param  iterable<int, Message>  $messages
     * @param  iterable<int, Tool>  $tools
     */
    public function __construct(
        private readonly array $schemaDefinition,
        string $systemInstructions = '',
        iterable $messages = [],
        iterable $tools = [],
        ?float $temperatureValue = null,
        ?float $topPValue = null,
        ?int $maxTokensValue = null,
        ?int $maxStepsValue = null,
    ) {
        parent::__construct(
            systemInstructions: $systemInstructions,
            messages: $messages,
            tools: $tools,
            temperatureValue: $temperatureValue,
            topPValue: $topPValue,
            maxTokensValue: $maxTokensValue,
            maxStepsValue: $maxStepsValue,
        );
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return DynamicSchemaBuilder::build($schema, $this->schemaDefinition);
    }
}
