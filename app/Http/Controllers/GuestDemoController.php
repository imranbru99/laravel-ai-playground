<?php

namespace App\Http\Controllers;

use App\DTOs\RunRequest;
use App\Models\AiModel;
use App\Services\Playground\ErrorMapper;
use App\Services\Playground\PlaygroundRunner;
use App\Services\Security\CaptchaVerifier;
use App\Services\Settings\SettingsStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class GuestDemoController extends Controller
{
    public function __construct(
        private readonly SettingsStore $settings,
        private readonly CaptchaVerifier $captcha,
        private readonly PlaygroundRunner $runner,
        private readonly ErrorMapper $errorMapper,
    ) {}

    public function __invoke(Request $request): JsonResponse
    {
        if (! $this->settings->getBool('demo_enabled', false)) {
            return response()->json([
                'message' => 'Guest demo is currently disabled. Create a free account and bring your own API key to use the playground.',
            ], 403);
        }

        if (! $this->captcha->verify($request)) {
            return response()->json([
                'message' => 'Anti-spam verification failed. Please answer the security challenge and try again.',
            ], 422);
        }

        $validated = $request->validate([
            'model_id' => ['required', 'integer', 'exists:ai_models,id'],
            'prompt' => ['required', 'string', 'max:600'],
        ]);

        $aiModel = AiModel::query()
            ->with('provider')
            ->whereKey((int) $validated['model_id'])
            ->where('enabled', true)
            ->where('is_demo_allowed', true)
            ->whereHas('provider', fn ($q) => $q->where('enabled', true))
            ->first();

        if (! $aiModel instanceof AiModel) {
            return response()->json([
                'message' => 'This model is not available in guest demo mode.',
            ], 403);
        }

        $maxOutputTokens = max(32, min(512, $this->settings->getInt('demo_max_output_tokens', 256)));

        try {
            $result = $this->runner->run(new RunRequest(
                provider: $aiModel->provider->slug,
                model: $aiModel->model_id,
                prompt: (string) $validated['prompt'],
                user: null,
                mode: 'demo',
                maxTokens: $maxOutputTokens,
                isGuestDemo: true,
                ipAddress: $request->ip(),
                timeoutSeconds: 30,
            ));

            if ($result->errorMessage !== null) {
                return response()->json([
                    'message' => $result->errorMessage,
                    'error_code' => $result->errorCode,
                ], 422);
            }

            return response()->json([
                'provider' => $aiModel->provider->slug,
                'model' => $aiModel->model_id,
                'response' => $result->text,
                'input_tokens' => $result->usage->inputTokens,
                'output_tokens' => $result->usage->outputTokens,
                'cost_label' => $result->usage->formattedCost(),
                'latency_ms' => $result->usage->latencyMs,
            ]);
        } catch (Throwable $exception) {
            $mapped = $this->errorMapper->map($exception);

            return response()->json([
                'message' => $mapped['message'],
                'error_code' => $mapped['code'],
            ], in_array($mapped['code'], ['rate_limited', 'budget_exceeded'], true) ? 429 : 422);
        }
    }
}
