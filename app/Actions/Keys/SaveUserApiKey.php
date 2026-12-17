<?php

namespace App\Actions\Keys;

use App\Models\AiProvider;
use App\Models\User;
use App\Models\UserApiKey;
use InvalidArgumentException;
use SensitiveParameter;

class SaveUserApiKey
{
    public function handle(User $user, AiProvider $provider, #[SensitiveParameter] string $plainKey): UserApiKey
    {
        $trimmed = trim($plainKey);

        if (strlen($trimmed) < 8) {
            throw new InvalidArgumentException('API key looks too short. Please paste the full key from your provider.');
        }

        $lastFour = substr($trimmed, -4);

        return UserApiKey::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'provider_id' => $provider->id,
            ],
            [
                'key' => $trimmed,
                'last_four' => $lastFour,
                'verified_at' => null,
            ]
        );
    }
}
