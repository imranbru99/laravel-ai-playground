<?php

namespace Database\Factories;

use App\Enums\Capability;
use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiModel>
 */
class AiModelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'provider_id' => AiProvider::factory(),
            'model_id' => 'model-'.fake()->unique()->slug(2),
            'label' => fake()->words(3, true),
            'capabilities' => [
                Capability::Streaming->value => true,
                Capability::SystemPrompt->value => true,
                Capability::Temperature->value => true,
                Capability::TopP->value => true,
                Capability::Vision->value => true,
                Capability::Documents->value => true,
                Capability::StructuredOutput->value => true,
                Capability::Tools->value => true,
                Capability::Reasoning->value => false,
            ],
            'context_window' => 200000,
            'max_output' => 16384,
            'input_price_per_mtok' => '1.0000',
            'output_price_per_mtok' => '5.0000',
            'enabled' => true,
            'is_default' => false,
            'is_demo_allowed' => false,
            'checked_at' => now()->toDateString(),
        ];
    }

    public function reasoningOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'capabilities' => [
                Capability::Streaming->value => true,
                Capability::SystemPrompt->value => true,
                Capability::Temperature->value => false,
                Capability::TopP->value => false,
                Capability::Vision->value => true,
                Capability::Documents->value => true,
                Capability::StructuredOutput->value => true,
                Capability::Tools->value => true,
                Capability::Reasoning->value => true,
            ],
        ]);
    }
}
