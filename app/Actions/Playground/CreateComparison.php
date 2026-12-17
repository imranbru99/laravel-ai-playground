<?php

namespace App\Actions\Playground;

use App\Models\Comparison;
use App\Models\User;

class CreateComparison
{
    /**
     * @param  array<string, mixed>  $params
     */
    public function handle(
        User $user,
        string $prompt,
        ?string $systemPrompt = null,
        array $params = [],
        bool $blindMode = false,
    ): Comparison {
        return Comparison::create([
            'user_id' => $user->id,
            'prompt' => $prompt,
            'system_prompt' => $systemPrompt,
            'params' => $params,
            'blind_mode' => $blindMode,
        ]);
    }
}
