<?php

namespace App\Enums;

enum Capability: string
{
    case Streaming = 'streaming';
    case SystemPrompt = 'system_prompt';
    case Temperature = 'temperature';
    case TopP = 'top_p';
    case Vision = 'vision';
    case Documents = 'documents';
    case StructuredOutput = 'structured_output';
    case Tools = 'tools';
    case Reasoning = 'reasoning';

    public function label(): string
    {
        return match ($this) {
            self::Streaming => 'Streaming',
            self::SystemPrompt => 'System prompt',
            self::Temperature => 'Temperature',
            self::TopP => 'Top P',
            self::Vision => 'Vision',
            self::Documents => 'Documents (PDF)',
            self::StructuredOutput => 'Structured output',
            self::Tools => 'Tool calling',
            self::Reasoning => 'Reasoning',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        $options = [];

        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }

    /**
     * @return array<string, bool>
     */
    public static function defaultMap(bool $value = false): array
    {
        $map = [];

        foreach (self::cases() as $case) {
            $map[$case->value] = $value;
        }

        return $map;
    }
}
