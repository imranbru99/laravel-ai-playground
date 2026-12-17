<?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\Conversational;
use Laravel\Ai\Contracts\HasTools;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Promptable;

class PlaygroundAgent implements Agent, Conversational, HasTools
{
    use Promptable;

    /**
     * @param  iterable<int, Message>  $messages
     * @param  iterable<int, Tool>  $tools
     */
    public function __construct(
        private readonly string $systemInstructions = '',
        private readonly iterable $messages = [],
        private readonly iterable $tools = [],
        private readonly ?float $temperatureValue = null,
        private readonly ?float $topPValue = null,
        private readonly ?int $maxTokensValue = null,
        private readonly ?int $maxStepsValue = null,
    ) {}

    public function instructions(): string
    {
        return $this->systemInstructions;
    }

    /**
     * @return iterable<int, Message>
     */
    public function messages(): iterable
    {
        return $this->messages;
    }

    /**
     * @return iterable<int, Tool>
     */
    public function tools(): iterable
    {
        return $this->tools;
    }

    public function temperature(): ?float
    {
        return $this->temperatureValue;
    }

    public function topP(): ?float
    {
        return $this->topPValue;
    }

    public function maxTokens(): ?int
    {
        return $this->maxTokensValue;
    }

    public function maxSteps(): ?int
    {
        return $this->maxStepsValue;
    }
}
