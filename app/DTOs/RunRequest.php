<?php

namespace App\DTOs;

use App\Models\Conversation;
use App\Models\User;
use Laravel\Ai\Contracts\Tool;
use Laravel\Ai\Files\File;

final readonly class RunRequest
{
    /**
     * @param  list<Tool>  $tools
     * @param  list<File>  $attachments
     * @param  array<string, mixed>|null  $jsonSchemaDefinition
     */
    public function __construct(
        public string $provider,
        public string $model,
        public string $prompt,
        public ?User $user = null,
        public ?Conversation $conversation = null,
        public ?int $comparisonId = null,
        public string $mode = 'chat',
        public ?string $systemPrompt = null,
        public ?float $temperature = null,
        public ?float $topP = null,
        public ?int $maxTokens = null,
        public int $maxSteps = 4,
        public array $tools = [],
        public array $attachments = [],
        public ?array $jsonSchemaDefinition = null,
        public bool $isGuestDemo = false,
        public ?string $ipAddress = null,
        public int $timeoutSeconds = 90,
    ) {}
}
