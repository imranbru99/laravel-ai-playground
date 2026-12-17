<?php

namespace App\Services\CodeExport;

use App\Enums\Provider;
use App\Models\Run;

class LaravelCodeExporter
{
    /**
     * Generate runnable Laravel code artifacts for a recorded Run.
     * API keys are ONLY ever referenced via env() / environment variables.
     *
     * @return array{agent: string, controller: string, http_client: string, curl: string, env: string}
     */
    public function export(Run $run): array
    {
        $provider = Provider::tryFrom($run->provider) ?? Provider::OpenAi;

        return [
            'agent' => $this->buildAgentClass($run),
            'controller' => $this->buildStreamingController($run, $provider),
            'http_client' => $this->buildHttpClientSnippet($run, $provider),
            'curl' => $this->buildCurlCommand($run, $provider),
            'env' => $this->buildEnvLines($run, $provider),
        ];
    }

    private function buildAgentClass(Run $run): string
    {
        $params = is_array($run->params) ? $run->params : [];
        $systemPrompt = var_export((string) ($params['system_prompt'] ?? 'You are a helpful assistant.'), true);
        $temperature = isset($params['temperature']) ? (string) (float) $params['temperature'] : 'null';
        $topP = isset($params['top_p']) ? (string) (float) $params['top_p'] : 'null';
        $maxTokens = isset($params['max_tokens']) ? (string) (int) $params['max_tokens'] : 'null';

        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;

class ExportedPlaygroundAgent implements Agent
{
    use Promptable;

    public function instructions(): string
    {
        return {$systemPrompt};
    }

    public function temperature(): ?float
    {
        return {$temperature};
    }

    public function topP(): ?float
    {
        return {$topP};
    }

    public function maxTokens(): ?int
    {
        return {$maxTokens};
    }
}
PHP;
    }

    private function buildStreamingController(Run $run, Provider $provider): string
    {
        $modelExport = var_export($run->model, true);
        $promptExport = var_export($run->prompt, true);
        $labCase = match ($provider) {
            Provider::OpenAi => 'Lab::OpenAI',
            Provider::Anthropic => 'Lab::Anthropic',
            Provider::Gemini => 'Lab::Gemini',
        };

        return <<<PHP
<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Ai\Agents\ExportedPlaygroundAgent;
use Illuminate\Http\Request;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Streaming\Events\TextDelta;
use Symfony\Component\HttpFoundation\StreamedResponse;

// Route::post('/ai/stream', [AiStreamController::class, 'stream']);
class AiStreamController extends Controller
{
    public function stream(Request \$request): StreamedResponse
    {
        \$prompt = (string) \$request->input('prompt', {$promptExport});

        return response()->stream(function () use (\$prompt): void {
            \$stream = (new ExportedPlaygroundAgent)->stream(
                prompt: \$prompt,
                provider: {$labCase},
                model: {$modelExport},
            );

            foreach (\$stream as \$event) {
                if (\$event instanceof TextDelta) {
                    echo 'data: '.json_encode(['delta' => \$event->delta])."\\n\\n";
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                }
            }
        }, 200, [
            'Content-Type' => 'text/event-stream; charset=UTF-8',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }
}
PHP;
    }

    private function buildHttpClientSnippet(Run $run, Provider $provider): string
    {
        $params = is_array($run->params) ? $run->params : [];
        $modelExport = var_export($run->model, true);
        $promptExport = var_export($run->prompt, true);
        $systemExport = var_export((string) ($params['system_prompt'] ?? ''), true);
        $maxTokens = (int) ($params['max_tokens'] ?? 1024);
        $envKey = $provider->envKey();

        return match ($provider) {
            Provider::OpenAi => <<<PHP
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

\$response = Http::withToken((string) env('{$envKey}'))
    ->timeout(60)
    ->post('https://api.openai.com/v1/chat/completions', [
        'model' => {$modelExport},
        'max_completion_tokens' => {$maxTokens},
        'messages' => array_values(array_filter([
            {$systemExport} !== '' ? ['role' => 'system', 'content' => {$systemExport}] : null,
            ['role' => 'user', 'content' => {$promptExport}],
        ])),
    ])
    ->throw()
    ->json();
PHP,
            Provider::Anthropic => <<<PHP
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

\$payload = [
    'model' => {$modelExport},
    'max_tokens' => {$maxTokens},
    'messages' => [
        ['role' => 'user', 'content' => {$promptExport}],
    ],
];

if ({$systemExport} !== '') {
    \$payload['system'] = {$systemExport};
}

\$response = Http::withHeaders([
    'x-api-key' => (string) env('{$envKey}'),
    'anthropic-version' => '2023-06-01',
])
    ->timeout(60)
    ->post('https://api.anthropic.com/v1/messages', \$payload)
    ->throw()
    ->json();
PHP,
            Provider::Gemini => <<<PHP
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;

\$model = {$modelExport};

\$response = Http::withHeaders([
    'x-goog-api-key' => (string) env('{$envKey}'),
])
    ->timeout(60)
    ->post("https://generativelanguage.googleapis.com/v1beta/models/{\$model}:generateContent", [
        'contents' => [
            ['role' => 'user', 'parts' => [['text' => {$promptExport}]]],
        ],
        'generationConfig' => [
            'maxOutputTokens' => {$maxTokens},
        ],
    ])
    ->throw()
    ->json();
PHP,
        };
    }

    private function buildCurlCommand(Run $run, Provider $provider): string
    {
        $params = is_array($run->params) ? $run->params : [];
        $maxTokens = (int) ($params['max_tokens'] ?? 1024);
        $envVar = '$'.$provider->envKey();

        return match ($provider) {
            Provider::OpenAi => sprintf(
                "curl https://api.openai.com/v1/chat/completions \\\n  -H \"Authorization: Bearer %s\" \\\n  -H \"Content-Type: application/json\" \\\n  -d '%s'",
                $envVar,
                json_encode([
                    'model' => $run->model,
                    'max_completion_tokens' => $maxTokens,
                    'messages' => [['role' => 'user', 'content' => $run->prompt]],
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ),
            Provider::Anthropic => sprintf(
                "curl https://api.anthropic.com/v1/messages \\\n  -H \"x-api-key: %s\" \\\n  -H \"anthropic-version: 2023-06-01\" \\\n  -H \"Content-Type: application/json\" \\\n  -d '%s'",
                $envVar,
                json_encode([
                    'model' => $run->model,
                    'max_tokens' => $maxTokens,
                    'messages' => [['role' => 'user', 'content' => $run->prompt]],
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ),
            Provider::Gemini => sprintf(
                "curl \"https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent\" \\\n  -H \"x-goog-api-key: %s\" \\\n  -H \"Content-Type: application/json\" \\\n  -d '%s'",
                $run->model,
                $envVar,
                json_encode([
                    'contents' => [['role' => 'user', 'parts' => [['text' => $run->prompt]]]],
                    'generationConfig' => ['maxOutputTokens' => $maxTokens],
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ),
        };
    }

    private function buildEnvLines(Run $run, Provider $provider): string
    {
        return implode("\n", [
            '# Add to your .env file (never commit real secrets)',
            $provider->envKey().'=your-api-key-here',
            'AI_DEFAULT_PROVIDER='.$provider->value,
            'AI_DEFAULT_MODEL='.$run->model,
        ]);
    }
}
