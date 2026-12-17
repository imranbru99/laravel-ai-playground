<?php

namespace Database\Factories;

use App\Models\AiProvider;
use App\Models\User;
use App\Models\UserApiKey;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserApiKey>
 */
class UserApiKeyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $secret = 'sk-test-'.Str::random(24);

        return [
            'user_id' => User::factory(),
            'provider_id' => AiProvider::factory(),
            'key' => $secret,
            'last_four' => substr($secret, -4),
            'verified_at' => null,
            'last_used_at' => null,
        ];
    }
}
