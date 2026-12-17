<?php

namespace App\Services\Keys;

use App\DTOs\ResolvedApiKey;
use App\Enums\KeySource;
use App\Exceptions\MissingApiKeyException;
use App\Models\AiProvider;
use App\Models\User;
use App\Models\UserApiKey;

class ApiKeyResolver
{
    /**
     * Resolve an API key in strict order:
     * 1. User's own stored encrypted key
     * 2. Platform key (only if the user is permitted or guest demo is explicitly enabled)
     * 3. Clear MissingApiKeyException
     */
    public function resolve(AiProvider $provider, ?User $user, bool $isGuestDemo = false): ResolvedApiKey
    {
        if ($user instanceof User) {
            $userKey = UserApiKey::query()
                ->where('user_id', $user->id)
                ->where('provider_id', $provider->id)
                ->first();

            if ($userKey instanceof UserApiKey && filled($userKey->key)) {
                return new ResolvedApiKey(
                    source: KeySource::User,
                    secret: $userKey->key,
                    userApiKey: $userKey,
                );
            }

            if ($user->allow_platform_keys || $user->isAdmin()) {
                $platformKey = $this->platformKeyFor($provider);

                if ($platformKey !== null) {
                    return new ResolvedApiKey(
                        source: KeySource::Platform,
                        secret: $platformKey,
                    );
                }
            }

            throw new MissingApiKeyException(
                "No {$provider->name} API key is configured for your account. Add your key on the API Keys page to run prompts with {$provider->name}."
            );
        }

        if ($isGuestDemo) {
            $platformKey = $this->platformKeyFor($provider);

            if ($platformKey !== null) {
                return new ResolvedApiKey(
                    source: KeySource::Demo,
                    secret: $platformKey,
                );
            }

            throw new MissingApiKeyException(
                "Guest demo is temporarily unavailable because {$provider->name} is not configured."
            );
        }

        throw new MissingApiKeyException(
            "Please sign in and add a {$provider->name} API key to run prompts."
        );
    }

    public function hasUsableKey(AiProvider $provider, ?User $user, bool $isGuestDemo = false): bool
    {
        try {
            $this->resolve($provider, $user, $isGuestDemo);

            return true;
        } catch (MissingApiKeyException) {
            return false;
        }
    }

    private function platformKeyFor(AiProvider $provider): ?string
    {
        $value = config("ai.providers.{$provider->slug}.key");

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim($value);
    }
}
