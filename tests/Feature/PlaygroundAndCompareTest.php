<?php

use App\Actions\Keys\SaveUserApiKey;
use App\Ai\Agents\PlaygroundAgent;
use App\DTOs\RunRequest;
use App\Enums\Provider;
use App\Enums\RunStatus;
use App\Livewire\Compare\CompareWorkspace;
use App\Livewire\Playground\Workspace;
use App\Models\AiProvider;
use App\Models\Comparison;
use App\Models\Conversation;
use App\Models\Run;
use App\Models\User;
use App\Services\Playground\PlaygroundRunner;
use App\Services\Playground\SafeMarkdownRenderer;
use Database\Seeders\AiProviderAndModelSeeder;
use Laravel\Ai\Exceptions\RateLimitedException;
use Laravel\Ai\Responses\AgentResponse;
use Laravel\Ai\Responses\Data\Meta;
use Laravel\Ai\Responses\Data\TextUsage;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
});

it('streams responses for all three providers via PlaygroundRunner and SSE endpoint', function (string $providerSlug, string $modelId): void {
    $user = User::factory()->create();
    $provider = AiProvider::query()->where('slug', $providerSlug)->firstOrFail();
    app(SaveUserApiKey::class)->handle($user, $provider, 'sk-test-fake-stream-key-123456');

    PlaygroundAgent::fake([
        new AgentResponse(
            invocationId: 'inv-1',
            text: "Hello from {$providerSlug}!",
            usage: new TextUsage(inputTokens: 40, outputTokens: 20),
            meta: new Meta(provider: $providerSlug, model: $modelId),
        ),
    ]);

    $response = $this->actingAs($user)->post(route('playground.stream'), [
        'provider' => $providerSlug,
        'model' => $modelId,
        'prompt' => 'Say hello',
        'mode' => 'chat',
        'max_tokens' => 256,
    ]);

    $response->assertSuccessful();
    expect($response->headers->get('X-Accel-Buffering'))->toBe('no')
        ->and($response->headers->get('Content-Type'))->toContain('text/event-stream');

    $streamContent = $response->streamedContent();
    expect($streamContent)
        ->toContain('event: delta')
        ->toContain('"Hello"')
        ->toContain('event: done');

    $run = Run::query()->where('user_id', $user->id)->latest('id')->firstOrFail();
    expect($run->status)->toBe(RunStatus::Completed)
        ->and($run->provider)->toBe($providerSlug)
        ->and($run->model)->toBe($modelId)
        ->and($run->response)->toBe("Hello from {$providerSlug}!")
        ->and($run->input_tokens)->toBe(40)
        ->and($run->output_tokens)->toBe(20)
        ->and($run->cost_usd)->not->toBeNull();
})->with([
    'openai' => [Provider::OpenAi->value, 'gpt-6.2-sol'],
    'anthropic' => [Provider::Anthropic->value, 'claude-sonnet-5-5'],
    'gemini' => [Provider::Gemini->value, 'gemini-4-hydrogen'],
]);

it('handles provider errors cleanly and marks cost as estimate unavailable when usage is missing', function (): void {
    $user = User::factory()->create();
    $provider = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    app(SaveUserApiKey::class)->handle($user, $provider, 'sk-test-error-key-999999');

    PlaygroundAgent::fake([
        function (): never {
            throw new RateLimitedException('429 rate limit exceeded');
        },
    ]);

    $runner = app(PlaygroundRunner::class);
    $result = $runner->stream(new RunRequest(
        provider: Provider::OpenAi->value,
        model: 'gpt-6.2-sol',
        prompt: 'Trigger error',
        user: $user,
    ));

    expect($result->status)->toBe(RunStatus::Failed)
        ->and($result->errorCode)->toBe('rate_limited')
        ->and($result->usage->formattedCost())->toBe('estimate unavailable')
        ->and($result->run->cost_usd)->toBeNull()
        ->and($result->run->formattedCost())->toBe('estimate unavailable');
});

it('strips temperature when a model does not support it and hides temperature in the playground UI', function (): void {
    $user = User::factory()->create();
    $provider = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    app(SaveUserApiKey::class)->handle($user, $provider, 'sk-test-reasoning-key-8888');

    PlaygroundAgent::fake(['Reasoned output']);

    $result = app(PlaygroundRunner::class)->run(new RunRequest(
        provider: Provider::OpenAi->value,
        model: 'gpt-6.2-astra',
        prompt: 'Solve puzzle',
        user: $user,
        temperature: 0.9,
        topP: 0.8,
    ));

    expect($result->run->params)->not->toHaveKey('temperature')
        ->and($result->run->params)->not->toHaveKey('top_p');

    Livewire::actingAs($user)
        ->test(Workspace::class)
        ->set('provider', 'openai')
        ->set('model', 'gpt-6.2-astra')
        ->assertSee('does not accept a custom temperature parameter');
});

it('supports conversation management, pin, rename, delete, and Markdown/JSON export', function (): void {
    $user = User::factory()->create();
    $conversation = Conversation::factory()->create([
        'user_id' => $user->id,
        'title' => 'Initial Title',
    ]);
    Run::factory()->create([
        'user_id' => $user->id,
        'conversation_id' => $conversation->id,
        'prompt' => 'Explain queues',
        'response' => 'Laravel queues defer slow jobs.',
    ]);

    Livewire::actingAs($user)
        ->test(Workspace::class)
        ->call('togglePin', $conversation->id)
        ->call('startRename', $conversation->id)
        ->set('editingTitleValue', 'Renamed Thread')
        ->call('saveRename');

    expect($conversation->fresh()->pinned)->toBeTrue()
        ->and($conversation->fresh()->title)->toBe('Renamed Thread');

    $this->actingAs($user)
        ->get(route('conversations.export.markdown', $conversation))
        ->assertSuccessful()
        ->assertSee('# Renamed Thread')
        ->assertSee('Laravel queues defer slow jobs.');

    $this->actingAs($user)
        ->get(route('conversations.export.json', $conversation))
        ->assertSuccessful()
        ->assertJsonPath('title', 'Renamed Thread');
});

it('sanitizes untrusted HTML in AI Markdown output', function (): void {
    $renderer = app(SafeMarkdownRenderer::class);
    $html = $renderer->render("Hello <script>alert('xss')</script> [click](javascript:alert(1)) **safe**");

    expect($html)
        ->not->toContain('<script>')
        ->not->toContain('javascript:')
        ->toContain('<strong>safe</strong>');
});

it('completes remaining compare columns when one column fails and reveals blind mode after vote', function (): void {
    $user = User::factory()->create();

    foreach (Provider::cases() as $p) {
        $record = AiProvider::query()->where('slug', $p->value)->firstOrFail();
        app(SaveUserApiKey::class)->handle($user, $record, "sk-compare-{$p->value}-12345678");
    }

    $comparison = Comparison::factory()->create([
        'user_id' => $user->id,
        'prompt' => 'Compare Laravel vs Symfony DI',
        'blind_mode' => true,
    ]);

    PlaygroundAgent::fake(function (string $prompt, mixed $attachments, mixed $provider, string $model): AgentResponse {
        if ($model === 'claude-sonnet-5-5') {
            throw new RuntimeException('Anthropic 529 overloaded');
        }

        return new AgentResponse(
            invocationId: 'cmp-'.$model,
            text: 'Side by side response text.',
            usage: new TextUsage(30, 45),
            meta: new Meta('test', $model),
        );
    });

    $runner = app(PlaygroundRunner::class);

    $r1 = $runner->stream(new RunRequest('openai', 'gpt-6.2-sol', $comparison->prompt, $user, comparisonId: $comparison->id, mode: 'compare'));
    $r2 = $runner->stream(new RunRequest('anthropic', 'claude-sonnet-5-5', $comparison->prompt, $user, comparisonId: $comparison->id, mode: 'compare'));
    $r3 = $runner->stream(new RunRequest('gemini', 'gemini-4-hydrogen', $comparison->prompt, $user, comparisonId: $comparison->id, mode: 'compare'));

    expect($r1->status)->toBe(RunStatus::Completed)
        ->and($r2->status)->toBe(RunStatus::Failed)
        ->and($r2->errorCode)->toBe('overloaded')
        ->and($r3->errorMessage)->toBeNull()
        ->and($r3->status)->toBe(RunStatus::Completed);

    // Blind mode hides model names until user votes
    Livewire::actingAs($user)
        ->test(CompareWorkspace::class)
        ->set('activeComparisonId', $comparison->id)
        ->assertSee('Model A')
        ->assertSee('Model B')
        ->assertSee('Model C')
        ->call('voteWinner', $r1->run->id)
        ->assertDontSee('Model A')
        ->assertSee('Winner');

    expect($comparison->fresh()->winner_run_id)->toBe($r1->run->id);
});
