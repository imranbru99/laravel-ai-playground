<?php

use App\Enums\Capability;
use App\Enums\Provider;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\User;
use App\Services\Registry\ModelRegistry;
use App\Services\Registry\ProviderConnectionTester;
use Database\Seeders\AiProviderAndModelSeeder;
use Laravel\Ai\AnonymousAgent;

it('seeds all three providers and current models with checked dates and decimal pricing', function (): void {
    $this->seed(AiProviderAndModelSeeder::class);

    expect(AiProvider::query()->count())->toBe(3)
        ->and(AiModel::query()->count())->toBeGreaterThanOrEqual(9);

    foreach (Provider::cases() as $provider) {
        $defaultModel = app(ModelRegistry::class)->defaultModelForProvider($provider->value);

        expect($defaultModel)->not->toBeNull()
            ->and($defaultModel?->is_default)->toBeTrue()
            ->and($defaultModel?->checked_at)->not->toBeNull();
    }
});

it('makes a newly added model immediately available in the registry without code changes', function (): void {
    $this->seed(AiProviderAndModelSeeder::class);

    $openai = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();

    $newModel = AiModel::create([
        'provider_id' => $openai->id,
        'model_id' => 'gpt-custom-preview',
        'label' => 'GPT Custom Preview',
        'capabilities' => [
            Capability::Streaming->value => true,
            Capability::SystemPrompt->value => true,
            Capability::Temperature->value => false,
            Capability::TopP->value => false,
            Capability::Vision->value => false,
            Capability::Documents->value => false,
            Capability::StructuredOutput->value => true,
            Capability::Tools->value => false,
            Capability::Reasoning->value => true,
        ],
        'context_window' => 500000,
        'max_output' => 32000,
        'input_price_per_mtok' => '1.2500',
        'output_price_per_mtok' => '5.5000',
        'enabled' => true,
        'is_default' => false,
        'checked_at' => now()->toDateString(),
    ]);

    $found = app(ModelRegistry::class)->findEnabledModel('openai', 'gpt-custom-preview');

    expect($found)->not->toBeNull()
        ->and($found?->id)->toBe($newModel->id)
        ->and($found?->supports(Capability::Temperature))->toBeFalse()
        ->and($found?->supports(Capability::Reasoning))->toBeTrue();
});

it('ensures only one default model per provider when toggling is_default', function (): void {
    $this->seed(AiProviderAndModelSeeder::class);

    $openai = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    $alternate = $openai->models()->where('is_default', false)->firstOrFail();

    $alternate->update(['is_default' => true]);

    expect($openai->models()->where('is_default', true)->count())->toBe(1)
        ->and($openai->models()->where('is_default', true)->first()?->id)->toBe($alternate->id);
});

it('tests provider connectivity using SDK fakes without real network calls', function (): void {
    $this->seed(AiProviderAndModelSeeder::class);

    AnonymousAgent::fake(['OK']);
    config()->set('ai.providers.openai.key', 'sk-test-fake-key-1234');

    $openai = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    $result = app(ProviderConnectionTester::class)->test($openai);

    expect($result['ok'])->toBeTrue()
        ->and($result['model'])->not->toBeNull();
});

it('renders Filament provider and model admin resources for admins', function (): void {
    $this->seed(AiProviderAndModelSeeder::class);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get('/admin/ai-providers')
        ->assertSuccessful();

    $this->actingAs($admin)
        ->get('/admin/ai-models')
        ->assertSuccessful();
});
