<?php

namespace Database\Factories;

use App\Models\PromptTemplate;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PromptTemplate>
 */
class PromptTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'category' => fake()->randomElement(['Coding', 'Laravel', 'Writing', 'Marketing', 'Data Extraction', 'Bangla & English']),
            'title' => fake()->sentence(4),
            'body' => 'Explain {{topic}} for a {{audience}} audience in {{tone}} tone.',
            'is_public' => false,
        ];
    }

    public function system(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => null,
            'is_public' => true,
        ]);
    }
}
