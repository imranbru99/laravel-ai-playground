<?php

namespace App\Services\Registry;

use App\Models\AiModel;
use App\Models\AiProvider;
use Illuminate\Support\Str;
use Laravel\Ai\AiManager;
use Laravel\Ai\AnonymousAgent;
use Throwable;

class ProviderConnectionTester
{
    public function __construct(
        private readonly AiManager $ai,
    ) {}

    /**
     * Test a provider's platform credentials or a specific API key with a minimal low-cost request.
     *
     * @return array{ok: bool, message: string, model: ?string, latency_ms: int}
     */
    public function test(AiProvider $provider, ?string $apiKey = null, ?AiModel $model = null): array
    {
        $startedAt = microtime(true);
        $providerEnum = $provider->providerEnum();

        if ($providerEnum === null) {
            return [
                'ok' => false,
                'message' => "Unsupported provider [{$provider->slug}].",
                'model' => null,
                'latency_ms' => 0,
            ];
        }

        $targetModel = $model ?? $provider->models()
            ->where('enabled', true)
            ->orderBy('input_price_per_mtok')
            ->first();

        if (! $targetModel instanceof AiModel) {
            return [
                'ok' => false,
                'message' => 'No enabled model is configured for this provider.',
                'model' => null,
                'latency_ms' => 0,
            ];
        }

        $resolvedKey = $apiKey ?? config("ai.providers.{$provider->slug}.key");

        if (! is_string($resolvedKey) || trim($resolvedKey) === '') {
            return [
                'ok' => false,
                'message' => "No API key configured for {$provider->name}. Set {$providerEnum->envKey()} or provide a key.",
                'model' => $targetModel->model_id,
                'latency_ms' => 0,
            ];
        }

        try {
            $providerTarget = $apiKey !== null
                ? $this->buildEphemeralProviderName($provider->slug, $apiKey)
                : $providerEnum->sdkLab();

            $agent = new AnonymousAgent(
                instructions: 'Reply with OK only.',
                messages: [],
                tools: [],
            );

            $agent->prompt(
                prompt: 'Respond with OK.',
                provider: $providerTarget,
                model: $targetModel->model_id,
                timeout: 15,
            );

            return [
                'ok' => true,
                'message' => "Connected to {$provider->name} ({$targetModel->model_id}).",
                'model' => $targetModel->model_id,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        } catch (Throwable $exception) {
            return [
                'ok' => false,
                'message' => $this->sanitizeErrorMessage($exception->getMessage(), $apiKey),
                'model' => $targetModel->model_id,
                'latency_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            ];
        } finally {
            if ($apiKey !== null) {
                $this->ai->flushState();
            }
        }
    }

    private function buildEphemeralProviderName(string $driver, string $apiKey): string
    {
        $name = 'verify_'.$driver.'_'.Str::random(12);

        $this->ai->build([
            'name' => $name,
            'driver' => $driver,
            'key' => $apiKey,
        ]);

        return $name;
    }

    private function sanitizeErrorMessage(string $message, ?string $secret): string
    {
        $clean = $secret !== null && $secret !== ''
            ? str_replace($secret, '[REDACTED]', $message)
            : $message;

        return Str::limit(trim($clean), 220);
    }
}
