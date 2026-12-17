<?php

namespace App\Services\Playground;

use App\Exceptions\BudgetExceededException;
use App\Exceptions\CapabilityUnsupportedException;
use App\Exceptions\MissingApiKeyException;
use App\Exceptions\RateLimitExceededException;
use App\Services\Keys\SecretRedactor;
use Laravel\Ai\Exceptions\InsufficientCreditsException;
use Laravel\Ai\Exceptions\InvalidApiKeyException;
use Laravel\Ai\Exceptions\ProviderConnectionException;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Exceptions\RateLimitedException;
use SensitiveParameter;
use Throwable;

class ErrorMapper
{
    /**
     * Map any provider or playground exception to a stable error code and user-friendly message.
     *
     * @return array{code: string, message: string}
     */
    public function map(Throwable $exception, #[SensitiveParameter] ?string $secret = null): array
    {
        if ($exception instanceof MissingApiKeyException) {
            return [
                'code' => 'missing_key',
                'message' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof CapabilityUnsupportedException) {
            return [
                'code' => 'capability_unsupported',
                'message' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof RateLimitExceededException) {
            return [
                'code' => 'rate_limited',
                'message' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof BudgetExceededException) {
            return [
                'code' => 'budget_exceeded',
                'message' => $exception->getMessage(),
            ];
        }

        if ($exception instanceof InvalidApiKeyException) {
            return [
                'code' => 'invalid_key',
                'message' => 'Your API key was rejected by the provider. Please verify or replace it on the API Keys page.',
            ];
        }

        if ($exception instanceof InsufficientCreditsException) {
            return [
                'code' => 'quota_exceeded',
                'message' => 'Your provider account has insufficient quota or credits for this request.',
            ];
        }

        if ($exception instanceof RateLimitedException) {
            return [
                'code' => 'rate_limited',
                'message' => 'The provider rate-limited this request. Wait a moment and try again.',
            ];
        }

        if ($exception instanceof ProviderOverloadedException) {
            return [
                'code' => 'overloaded',
                'message' => 'The selected provider is temporarily overloaded. Please retry in a few seconds.',
            ];
        }

        if ($exception instanceof ProviderConnectionException) {
            return [
                'code' => 'timeout',
                'message' => 'The request timed out or could not reach the provider. Please retry.',
            ];
        }

        $raw = strtolower(SecretRedactor::redact($exception->getMessage(), $secret));

        return match (true) {
            str_contains($raw, 'invalid api key'), str_contains($raw, 'incorrect api key'), str_contains($raw, 'authentication'), str_contains($raw, 'unauthorized'), str_contains($raw, '401') => [
                'code' => 'invalid_key',
                'message' => 'Authentication failed with the provider. Check that your API key is valid and active.',
            ],
            str_contains($raw, 'insufficient_quota'), str_contains($raw, 'quota'), str_contains($raw, 'billing'), str_contains($raw, 'credit') => [
                'code' => 'quota_exceeded',
                'message' => 'Provider billing quota or credit limit was exceeded.',
            ],
            str_contains($raw, 'rate limit'), str_contains($raw, 'too many requests'), str_contains($raw, '429') => [
                'code' => 'rate_limited',
                'message' => 'Provider rate limit reached. Please wait a moment before sending another prompt.',
            ],
            str_contains($raw, 'model_not_found'), str_contains($raw, 'does not exist'), str_contains($raw, 'model unavailable'), str_contains($raw, '404') => [
                'code' => 'model_unavailable',
                'message' => 'The selected model is unavailable or not enabled for your API key.',
            ],
            str_contains($raw, 'context length'), str_contains($raw, 'too many tokens'), str_contains($raw, 'maximum context'), str_contains($raw, 'prompt is too long') => [
                'code' => 'context_too_long',
                'message' => 'Your prompt and conversation history exceed the model context window. Shorten the input or start a new conversation.',
            ],
            str_contains($raw, 'content_policy'), str_contains($raw, 'safety'), str_contains($raw, 'blocked'), str_contains($raw, 'refused') => [
                'code' => 'content_blocked',
                'message' => 'The provider blocked this request or response under its safety policy.',
            ],
            str_contains($raw, 'timed out'), str_contains($raw, 'timeout'), str_contains($raw, 'curl error 28') => [
                'code' => 'timeout',
                'message' => 'The provider request timed out before finishing.',
            ],
            str_contains($raw, 'overloaded'), str_contains($raw, '503'), str_contains($raw, '529') => [
                'code' => 'overloaded',
                'message' => 'The provider is currently experiencing high load. Please try again shortly.',
            ],
            default => [
                'code' => 'provider_error',
                'message' => 'The provider returned an error: '.SecretRedactor::redact($exception->getMessage(), $secret),
            ],
        };
    }
}
