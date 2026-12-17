<?php

namespace App\DTOs;

final readonly class UsageData
{
    public function __construct(
        public ?int $inputTokens,
        public ?int $outputTokens,
        public ?string $costUsd,
        public ?int $firstTokenMs = null,
        public ?int $latencyMs = null,
    ) {}

    public function hasUsage(): bool
    {
        return $this->inputTokens !== null || $this->outputTokens !== null;
    }

    public function formattedCost(): string
    {
        if ($this->costUsd === null || ! $this->hasUsage()) {
            return 'estimate unavailable';
        }

        return '$'.number_format((float) $this->costUsd, 6);
    }
}
