<?php

namespace Database\Factories;

use App\Models\Run;
use App\Models\ShareLink;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ShareLink>
 */
class ShareLinkFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'run_id' => Run::factory(),
            'comparison_id' => null,
            'token' => Str::random(48),
            'expires_at' => now()->addDays(7),
            'views' => 0,
            'revoked_at' => null,
        ];
    }
}
