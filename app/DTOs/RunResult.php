<?php

namespace App\DTOs;

use App\Enums\RunStatus;
use App\Models\Run;

final readonly class RunResult
{
    /**
     * @param  array<string, mixed>|null  $structuredOutput
     * @param  list<array<string, mixed>>  $toolTrace
     */
    public function __construct(
        public Run $run,
        public RunStatus $status,
        public string $text,
        public UsageData $usage,
        public ?string $errorCode = null,
        public ?string $errorMessage = null,
        public ?array $structuredOutput = null,
        public array $toolTrace = [],
    ) {}
}
