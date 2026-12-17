<?php

namespace App\Http\Controllers;

use App\DTOs\RunRequest;
use App\Models\Comparison;
use App\Models\Conversation;
use App\Models\User;
use App\Services\Playground\ErrorMapper;
use App\Services\Playground\PlaygroundRunner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class PlaygroundStreamController extends Controller
{
    public function __construct(
        private readonly PlaygroundRunner $runner,
        private readonly ErrorMapper $errorMapper,
    ) {}

    public function stream(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'provider' => ['required', 'string', 'max:40'],
            'model' => ['required', 'string', 'max:120'],
            'prompt' => ['required', 'string', 'max:32000'],
            'conversation_id' => ['nullable', 'integer'],
            'comparison_id' => ['nullable', 'integer'],
            'mode' => ['nullable', 'string', 'in:chat,compare'],
            'system_prompt' => ['nullable', 'string', 'max:8000'],
            'temperature' => ['nullable', 'numeric', 'min:0', 'max:2'],
            'top_p' => ['nullable', 'numeric', 'min:0', 'max:1'],
            'max_tokens' => ['nullable', 'integer', 'min:1', 'max:128000'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $conversation = null;
        $comparisonId = null;

        if (! empty($validated['conversation_id'])) {
            $conversation = Conversation::query()->findOrFail((int) $validated['conversation_id']);
            Gate::authorize('update', $conversation);
        } elseif (($validated['mode'] ?? 'chat') === 'chat') {
            $conversation = Conversation::create([
                'user_id' => $user->id,
                'title' => Str::limit(trim((string) $validated['prompt']), 60),
                'system_prompt' => $validated['system_prompt'] ?? null,
            ]);
        }

        if (! empty($validated['comparison_id'])) {
            $comparison = Comparison::query()->findOrFail((int) $validated['comparison_id']);
            Gate::authorize('update', $comparison);
            $comparisonId = $comparison->id;
        }

        // Release session lock before opening long-lived SSE stream so concurrent compare streams never block each other.
        if ($request->hasSession()) {
            $request->session()->save();
        }

        $runRequest = new RunRequest(
            provider: (string) $validated['provider'],
            model: (string) $validated['model'],
            prompt: (string) $validated['prompt'],
            user: $user,
            conversation: $conversation,
            comparisonId: $comparisonId,
            mode: (string) ($validated['mode'] ?? 'chat'),
            systemPrompt: $validated['system_prompt'] ?? $conversation?->system_prompt,
            temperature: isset($validated['temperature']) ? (float) $validated['temperature'] : null,
            topP: isset($validated['top_p']) ? (float) $validated['top_p'] : null,
            maxTokens: isset($validated['max_tokens']) ? (int) $validated['max_tokens'] : null,
            ipAddress: $request->ip(),
        );

        return response()->stream(function () use ($runRequest, $conversation): void {
            $emit = function (string $event, array $data): void {
                echo "event: {$event}\n";
                echo 'data: '.json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n\n";

                if (ob_get_level() > 0) {
                    @ob_flush();
                }

                flush();
            };

            if ($conversation instanceof Conversation) {
                $emit('conversation', [
                    'id' => $conversation->id,
                    'title' => $conversation->title,
                ]);
            }

            try {
                $this->runner->stream(
                    request: $runRequest,
                    onEvent: $emit,
                    isCancelled: fn (): bool => connection_aborted() === 1,
                );
            } catch (Throwable $exception) {
                $mapped = $this->errorMapper->map($exception);
                $emit('error', $mapped);
                $emit('done', [
                    'status' => 'failed',
                    'error_code' => $mapped['code'],
                    'error_message' => $mapped['message'],
                ]);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Connection' => 'keep-alive',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
