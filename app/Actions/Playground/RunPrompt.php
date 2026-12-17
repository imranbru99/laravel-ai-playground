<?php

namespace App\Actions\Playground;

use App\DTOs\RunRequest;
use App\DTOs\RunResult;
use App\Services\Playground\PlaygroundRunner;

class RunPrompt
{
    public function __construct(
        private readonly PlaygroundRunner $runner,
    ) {}

    public function handle(RunRequest $request): RunResult
    {
        return $this->runner->run($request);
    }
}
