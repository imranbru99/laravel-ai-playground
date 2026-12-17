<?php

namespace App\Services\Keys;

use App\DTOs\ResolvedApiKey;
use App\Enums\Provider;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Laravel\Ai\AiManager;

class RuntimeProviderBuilder
{
    public function __construct(
        private readonly AiManager $ai,
    ) {}

    /**
     * Build an isolated on-demand provider instance at runtime without mutating global config.
     * Custom user base URLs are intentionally disallowed to prevent SSRF.
     */
    public function build(Provider $provider, ResolvedApiKey $resolvedKey): string
    {
        $driver = $provider->value;
        $ephemeralName = 'runtime_'.$driver.'_'.Str::random(16);

        $config = [
            'name' => $ephemeralName,
            'driver' => $driver,
            'key' => $resolvedKey->secret,
        ];

        $this->ai->build($config);

        return $ephemeralName;
    }

    /**
     * Guard against any caller attempting to pass a custom base URL.
     */
    public function assertOfficialEndpointOnly(?string $customUrl = null): void
    {
        if ($customUrl !== null && trim($customUrl) !== '') {
            throw new InvalidArgumentException('Custom provider base URLs are disabled for security.');
        }
    }

    public function flush(): void
    {
        $this->ai->flushState();
    }
}
