<?php

namespace App\DTOs;

use App\Enums\KeySource;
use App\Models\UserApiKey;
use SensitiveParameter;

final readonly class ResolvedApiKey
{
    public function __construct(
        public KeySource $source,
        #[SensitiveParameter]
        public string $secret,
        public ?UserApiKey $userApiKey = null,
    ) {}

    /**
     * Prevent accidental exposure in debug dumps or serialized logs.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'source' => $this->source->value,
            'secret' => '[REDACTED]',
            'user_api_key_id' => $this->userApiKey?->id,
        ];
    }
}
