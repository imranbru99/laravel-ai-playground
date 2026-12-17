<?php

namespace Database\Factories;

use App\Enums\Provider;
use App\Models\AiProvider;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AiProvider>
 */
class AiProviderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $provider = fake()->randomElement(Provider::cases());

        return [
            'slug' => $provider->value,
            'name' => $provider->label(),
            'enabled' => true,
            'sort' => 1,
        ];
    }
}
