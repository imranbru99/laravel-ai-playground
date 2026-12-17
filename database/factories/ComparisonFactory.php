<?php

namespace Database\Factories;

use App\Models\Comparison;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Comparison>
 */
class ComparisonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'prompt' => fake()->paragraph(),
            'system_prompt' => null,
            'params' => ['max_tokens' => 512],
            'blind_mode' => false,
            'winner_run_id' => null,
        ];
    }
}
