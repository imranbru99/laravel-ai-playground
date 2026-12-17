<?php

namespace App\Services\Playground;

use App\Ai\Agents\PlaygroundAgent;
use App\Ai\Agents\StructuredPlaygroundAgent;
use App\DTOs\RunRequest;
use App\DTOs\RunResult;
use App\DTOs\UsageData;
use App\Enums\Capability;
use App\Enums\Provider;
use App\Enums\RunStatus;
use App\Exceptions\CapabilityUnsupportedException;
use App\Models\AiModel;
use App\Models\Conversation;
use App\Models\Run;
use App\Services\Keys\ApiKeyResolver;
use App\Services\Keys\RuntimeProviderBuilder;
use App\Services\Keys\SecretRedactor;
use App\Services\Pricing\CostCalculator;
use App\Services\Registry\ModelRegistry;
use App\Services\Usage\BudgetAndLimitGuard;
use Laravel\Ai\Messages\AssistantMessage;
use Laravel\Ai\Messages\Message;
use Laravel\Ai\Messages\UserMessage;
use Laravel\Ai\Responses\Data\TextUsage;
use Laravel\Ai\Responses\StructuredAgentResponse;
use Laravel\Ai\Streaming\Events\Error as StreamErrorEvent;
use Laravel\Ai\Streaming\Events\ReasoningDelta;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall as StreamToolCall;
use Laravel\Ai\Streaming\Events\ToolResult as StreamToolResult;
use Throwable;

/**
 * The single service authorized to communicate with the Laravel AI SDK (laravel/ai).
 * Chat, compare, structured output, tool calling, vision/documents, and the public demo
 * all execute through this service.
 */
class PlaygroundRunner
{
    public function __construct(
        private readonly ModelRegistry $registry,
        private readonly ApiKeyResolver $keyResolver,
        private readonly RuntimeProviderBuilder $providerBuilder,
        private readonly CostCalculator $costCalculator,
        private readonly ErrorMapper $errorMapper,
        private readonly BudgetAndLimitGuard $guard,
    ) {}

    /**
     * Stream a prompt run, invoking $onEvent for each normalized event.
     *
     * @param  (callable(string, array<string, mixed>): void)|null  $onEvent
     * @param  (callable(): bool)|null  $isCancelled
     */
    public function stream(RunRequest $request, ?callable $onEvent = null, ?callable $isCancelled = null): RunResult
    {
        return $this->execute($request, stream: true, onEvent: $onEvent, isCancelled: $isCancelled);
    }

    /**
     * Execute a synchronous (non-streaming) prompt run (e.g. structured output).
     */
    public function run(RunRequest $request): RunResult
    {
        return $this->execute($request, stream: false);
    }

    /**
     * @param  (callable(string, array<string, mixed>): void)|null  $onEvent
     * @param  (callable(): bool)|null  $isCancelled
     */
    private function execute(
        RunRequest $request,
        bool $stream,
        ?callable $onEvent = null,
        ?callable $isCancelled = null,
    ): RunResult {
        $startedAt = microtime(true);
        $providerEnum = Provider::tryFrom($request->provider);

        if ($providerEnum === null) {
            throw new CapabilityUnsupportedException("Unknown AI provider [{$request->provider}].");
        }

        $aiModel = $this->registry->findEnabledModel($request->provider, $request->model);

        if (! $aiModel instanceof AiModel) {
            throw new CapabilityUnsupportedException("Model [{$request->model}] is not enabled for {$providerEnum->label()}.");
        }

        $this->assertRequiredCapabilities($aiModel, $request, $stream);
        $this->guard->checkRateAndDailyLimits($request->user, $request->ipAddress, $request->isGuestDemo);

        $resolvedKey = $this->keyResolver->resolve($aiModel->provider, $request->user, $request->isGuestDemo);

        $filteredParams = $this->filterParamsByCapabilities($aiModel, $request);
        $effectiveMaxTokens = (int) ($filteredParams['max_tokens'] ?? min(2048, $aiModel->max_output));

        $estimatedMaxCost = $this->costCalculator->estimateMaxCost(
            $aiModel,
            $request->prompt,
            $filteredParams['system_prompt'] ?? null,
            $effectiveMaxTokens,
        );

        $reservation = $this->guard->reservePlatformBudget($resolvedKey->source, $estimatedMaxCost);
        $streamSlot = $stream ? $this->guard->acquireStreamSlot($request->user) : null;

        $run = Run::create([
            'user_id' => $request->user?->id,
            'conversation_id' => $request->conversation?->id,
            'comparison_id' => $request->comparisonId,
            'provider' => $aiModel->provider->slug,
            'model' => $aiModel->model_id,
            'mode' => $request->mode,
            'params' => $filteredParams,
            'prompt' => $request->prompt,
            'status' => RunStatus::Pending,
            'key_source' => $resolvedKey->source,
            'ip_hash' => $this->guard->hashIp($request->ipAddress),
            'inspector_payload' => SecretRedactor::redactArray([
                'request' => [
                    'provider' => $aiModel->provider->slug,
                    'model' => $aiModel->model_id,
                    'mode' => $request->mode,
                    'params' => $filteredParams,
                    'prompt' => $request->prompt,
                    'history_turns' => $request->conversation ? $request->conversation->runs()->count() : 0,
                    'attachments_count' => count($request->attachments),
                    'tools' => array_map(fn ($tool): string => class_basename($tool), $request->tools),
                    'key_source' => $resolvedKey->source->value,
                ],
            ], $resolvedKey->secret),
        ]);

        if ($onEvent !== null) {
            $onEvent('meta', [
                'run_id' => $run->id,
                'ulid' => $run->ulid,
                'provider' => $run->provider,
                'model' => $run->model,
                'key_source' => $resolvedKey->source->value,
            ]);
        }

        $actualCostUsd = null;
        $accumulatedText = '';
        $firstTokenMs = null;
        $inputTokens = null;
        $outputTokens = null;
        /** @var list<array<string, mixed>> $toolTrace */
        $toolTrace = [];
        $structuredOutput = null;
        $finalStatus = RunStatus::Completed;
        $errorCode = null;
        $errorMessage = null;

        try {
            $runtimeProviderName = $this->providerBuilder->build($providerEnum, $resolvedKey);
            $historyMessages = $this->buildHistoryMessages($request->conversation, $run->id);

            $agent = $request->jsonSchemaDefinition !== null
                ? new StructuredPlaygroundAgent(
                    schemaDefinition: $request->jsonSchemaDefinition,
                    systemInstructions: (string) ($filteredParams['system_prompt'] ?? ''),
                    messages: $historyMessages,
                    tools: $request->tools,
                    temperatureValue: $filteredParams['temperature'] ?? null,
                    topPValue: $filteredParams['top_p'] ?? null,
                    maxTokensValue: $filteredParams['max_tokens'] ?? null,
                    maxStepsValue: $request->maxSteps,
                )
                : new PlaygroundAgent(
                    systemInstructions: (string) ($filteredParams['system_prompt'] ?? ''),
                    messages: $historyMessages,
                    tools: $request->tools,
                    temperatureValue: $filteredParams['temperature'] ?? null,
                    topPValue: $filteredParams['top_p'] ?? null,
                    maxTokensValue: $filteredParams['max_tokens'] ?? null,
                    maxStepsValue: $request->maxSteps,
                );

            if ($stream && $request->jsonSchemaDefinition === null && $aiModel->supports(Capability::Streaming)) {
                $run->forceFill(['status' => RunStatus::Streaming])->save();

                $streamResponse = $agent->stream(
                    prompt: $request->prompt,
                    attachments: $request->attachments,
                    provider: $runtimeProviderName,
                    model: $aiModel->model_id,
                    timeout: $request->timeoutSeconds,
                );

                foreach ($streamResponse as $event) {
                    if ($isCancelled !== null && $isCancelled()) {
                        $finalStatus = RunStatus::Cancelled;
                        break;
                    }

                    if ($event instanceof TextDelta) {
                        if ($firstTokenMs === null) {
                            $firstTokenMs = (int) round((microtime(true) - $startedAt) * 1000);
                        }

                        $accumulatedText .= $event->delta;

                        if ($onEvent !== null) {
                            $onEvent('delta', ['delta' => $event->delta]);
                        }
                    } elseif ($event instanceof ReasoningDelta) {
                        if ($onEvent !== null) {
                            $onEvent('reasoning', ['delta' => $event->delta]);
                        }
                    } elseif ($event instanceof StreamToolCall) {
                        $entry = [
                            'type' => 'call',
                            'id' => $event->toolCall->id,
                            'name' => $event->toolCall->name,
                            'arguments' => $event->toolCall->arguments,
                        ];
                        $toolTrace[] = $entry;

                        if ($onEvent !== null) {
                            $onEvent('tool_call', $entry);
                        }
                    } elseif ($event instanceof StreamToolResult) {
                        $entry = [
                            'type' => 'result',
                            'id' => $event->toolResult->id,
                            'name' => $event->toolResult->name,
                            'result' => $event->toolResult->result,
                        ];
                        $toolTrace[] = $entry;

                        if ($onEvent !== null) {
                            $onEvent('tool_result', $entry);
                        }
                    } elseif ($event instanceof StreamEnd) {
                        [$inputTokens, $outputTokens] = $this->extractUsage($event->usage);
                    } elseif ($event instanceof StreamErrorEvent) {
                        $finalStatus = RunStatus::Failed;
                        $errorCode = $event->type !== '' ? $event->type : 'stream_error';
                        $errorMessage = SecretRedactor::redact($event->message, $resolvedKey->secret);

                        if ($event->usage instanceof TextUsage) {
                            [$inputTokens, $outputTokens] = $this->extractUsage($event->usage);
                        }

                        if ($onEvent !== null) {
                            $onEvent('error', [
                                'code' => $errorCode,
                                'message' => $errorMessage,
                            ]);
                        }

                        break;
                    }
                }

                if ($inputTokens === null && $outputTokens === null && $streamResponse->usage instanceof TextUsage) {
                    [$inputTokens, $outputTokens] = $this->extractUsage($streamResponse->usage);
                }
            } else {
                $response = $agent->prompt(
                    prompt: $request->prompt,
                    attachments: $request->attachments,
                    provider: $runtimeProviderName,
                    model: $aiModel->model_id,
                    timeout: $request->timeoutSeconds,
                );

                $firstTokenMs = (int) round((microtime(true) - $startedAt) * 1000);
                $accumulatedText = $response->text;

                if ($response instanceof StructuredAgentResponse) {
                    $structuredOutput = $response->toArray();
                }

                foreach ($response->toolCalls as $call) {
                    $toolTrace[] = [
                        'type' => 'call',
                        'id' => $call->id,
                        'name' => $call->name,
                        'arguments' => $call->arguments,
                    ];
                }

                foreach ($response->toolResults as $result) {
                    $toolTrace[] = [
                        'type' => 'result',
                        'id' => $result->id,
                        'name' => $result->name,
                        'result' => $result->result,
                    ];
                }

                [$inputTokens, $outputTokens] = $this->extractUsage($response->usage);

                if ($onEvent !== null && $accumulatedText !== '') {
                    $onEvent('delta', ['delta' => $accumulatedText]);
                }
            }

            if ($resolvedKey->userApiKey !== null) {
                $resolvedKey->userApiKey->forceFill(['last_used_at' => now()])->save();
            }
        } catch (Throwable $exception) {
            $mapped = $this->errorMapper->map($exception, $resolvedKey->secret);
            $finalStatus = RunStatus::Failed;
            $errorCode = $mapped['code'];
            $errorMessage = $mapped['message'];

            if ($onEvent !== null) {
                $onEvent('error', [
                    'code' => $errorCode,
                    'message' => $errorMessage,
                ]);
            }
        } finally {
            $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
            $actualCostUsd = $this->costCalculator->calculate($aiModel, $inputTokens, $outputTokens);

            $inspector = is_array($run->inspector_payload) ? $run->inspector_payload : [];
            $inspector['response'] = SecretRedactor::redactArray([
                'status' => $finalStatus->value,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'cost_usd' => $actualCostUsd,
                'first_token_ms' => $firstTokenMs,
                'latency_ms' => $latencyMs,
                'tool_calls_count' => count($toolTrace),
            ], $resolvedKey->secret);

            $run->forceFill([
                'response' => $accumulatedText !== '' ? $accumulatedText : null,
                'structured_output' => $structuredOutput,
                'tool_trace' => $toolTrace !== [] ? $toolTrace : null,
                'inspector_payload' => $inspector,
                'status' => $finalStatus,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'cost_usd' => $actualCostUsd,
                'latency_ms' => $latencyMs,
                'first_token_ms' => $firstTokenMs,
            ])->save();

            $this->guard->settlePlatformBudget($reservation, $actualCostUsd);
            $this->guard->releaseStreamSlot($streamSlot);
            $this->providerBuilder->flush();
        }

        $usageData = new UsageData(
            inputTokens: $inputTokens,
            outputTokens: $outputTokens,
            costUsd: $actualCostUsd,
            firstTokenMs: $firstTokenMs,
            latencyMs: $run->latency_ms,
        );

        if ($onEvent !== null) {
            $onEvent('done', [
                'run_id' => $run->id,
                'ulid' => $run->ulid,
                'status' => $finalStatus->value,
                'input_tokens' => $inputTokens,
                'output_tokens' => $outputTokens,
                'cost_usd' => $actualCostUsd,
                'cost_label' => $usageData->formattedCost(),
                'first_token_ms' => $firstTokenMs,
                'latency_ms' => $run->latency_ms,
                'error_code' => $errorCode,
                'error_message' => $errorMessage,
            ]);
        }

        return new RunResult(
            run: $run->fresh() ?? $run,
            status: $finalStatus,
            text: $accumulatedText,
            usage: $usageData,
            errorCode: $errorCode,
            errorMessage: $errorMessage,
            structuredOutput: $structuredOutput,
            toolTrace: $toolTrace,
        );
    }

    private function assertRequiredCapabilities(AiModel $model, RunRequest $request, bool $stream): void
    {
        if ($request->jsonSchemaDefinition !== null && ! $model->supports(Capability::StructuredOutput)) {
            throw new CapabilityUnsupportedException("Model [{$model->label}] does not support structured JSON output.");
        }

        if ($request->tools !== [] && ! $model->supports(Capability::Tools)) {
            throw new CapabilityUnsupportedException("Model [{$model->label}] does not support tool calling.");
        }

        foreach ($request->attachments as $attachment) {
            $isDocument = str_contains($attachment::class, 'Document');

            if ($isDocument && ! $model->supports(Capability::Documents)) {
                throw new CapabilityUnsupportedException("Model [{$model->label}] does not support PDF/document inputs.");
            }

            if (! $isDocument && ! $model->supports(Capability::Vision)) {
                throw new CapabilityUnsupportedException("Model [{$model->label}] does not support vision/image inputs.");
            }
        }
    }

    /**
     * Keep only parameters explicitly supported by the model's capability flags.
     *
     * @return array<string, mixed>
     */
    private function filterParamsByCapabilities(AiModel $model, RunRequest $request): array
    {
        $params = [];

        if ($model->supports(Capability::SystemPrompt) && filled($request->systemPrompt)) {
            $params['system_prompt'] = trim((string) $request->systemPrompt);
        }

        if ($model->supports(Capability::Temperature) && $request->temperature !== null) {
            $params['temperature'] = max(0.0, min(2.0, $request->temperature));
        }

        if ($model->supports(Capability::TopP) && $request->topP !== null) {
            $params['top_p'] = max(0.0, min(1.0, $request->topP));
        }

        if ($request->maxTokens !== null && $request->maxTokens > 0) {
            $params['max_tokens'] = min($request->maxTokens, $model->max_output);
        }

        return $params;
    }

    /**
     * @return list<Message>
     */
    private function buildHistoryMessages(?Conversation $conversation, int $currentRunId): array
    {
        if (! $conversation instanceof Conversation) {
            return [];
        }

        $previousRuns = $conversation->runs()
            ->where('id', '<', $currentRunId)
            ->whereIn('status', [RunStatus::Completed->value, RunStatus::Cancelled->value])
            ->orderBy('id')
            ->limit(20)
            ->get();

        $messages = [];

        foreach ($previousRuns as $previous) {
            $messages[] = new UserMessage($previous->prompt);

            if (filled($previous->response)) {
                $messages[] = new AssistantMessage((string) $previous->response);
            }
        }

        return $messages;
    }

    /**
     * Preserve null when provider omitted usage (0/0 with no usage reported) so cost shows "estimate unavailable".
     *
     * @return array{0: ?int, 1: ?int}
     */
    private function extractUsage(?TextUsage $usage): array
    {
        if (! $usage instanceof TextUsage) {
            return [null, null];
        }

        if ($usage->inputTokens === 0 && $usage->outputTokens === 0) {
            return [null, null];
        }

        return [$usage->inputTokens, $usage->outputTokens];
    }
}
