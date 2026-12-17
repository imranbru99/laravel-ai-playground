<?php

namespace Database\Factories;

use App\Enums\KeySource;
use App\Enums\Provider;
use App\Enums\RunStatus;
use App\Models\Run;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Run>
 */
class RunFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ulid' => (string) Str::ulid(),
            'user_id' => User::factory(),
            'conversation_id' => null,
            'comparison_id' => null,
            'provider' => Provider::OpenAi->value,
            'model' => 'gpt-6.2-sol',
            'mode' => 'chat',
            'params' => ['temperature' => 0.7, 'max_tokens' => 1024],
            'prompt' => fake()->sentence(),
            'response' => fake()->paragraph(),
            'status' => RunStatus::Completed,
            'input_tokens' => 120,
            'output_tokens' => 240,
            'cost_usd' => '0.00264000',
            'latency_ms' => 980,
            'first_token_ms' => 210,
            'key_source' => KeySource::User,
        ];
    }
}
