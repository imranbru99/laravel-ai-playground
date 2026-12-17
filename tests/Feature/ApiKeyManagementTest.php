<?php

use App\Actions\Keys\SaveUserApiKey;
use App\Enums\KeySource;
use App\Enums\Provider;
use App\Exceptions\MissingApiKeyException;
use App\Livewire\Keys\ApiKeyManager;
use App\Models\AiProvider;
use App\Models\User;
use App\Models\UserApiKey;
use App\Services\Keys\ApiKeyResolver;
use App\Services\Keys\RuntimeProviderBuilder;
use App\Services\Keys\SecretRedactor;
use Database\Seeders\AiProviderAndModelSeeder;
use Illuminate\Support\Facades\DB;
use Laravel\Ai\AnonymousAgent;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
});

it('encrypts API keys at rest and never exposes them in responses, Livewire state, or logs', function (): void {
    $user = User::factory()->create();
    $provider = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    $secret = 'sk-super-secret-live-token-9876543210';

    $component = Livewire::actingAs($user)
        ->test(ApiKeyManager::class)
        ->set("inputs.{$provider->id}", $secret)
        ->call('saveKey', $provider->id)
        ->assertSet("inputs.{$provider->id}", '')
        ->assertSee('••••••••3210')
        ->assertDontSee($secret);

    $snapshotJson = json_encode($component->snapshot);
    expect($snapshotJson)->not->toContain($secret);

    $rawKey = DB::table('user_api_keys')
        ->where('user_id', $user->id)
        ->where('provider_id', $provider->id)
        ->value('key');

    expect($rawKey)->not->toBe($secret);

    $model = UserApiKey::query()->where('user_id', $user->id)->firstOrFail();
    expect($model->key)->toBe($secret)
        ->and($model->toArray())->not->toHaveKey('key');

    $pageResponse = $this->actingAs($user)->get(route('keys.index'))->assertSuccessful();
    expect($pageResponse->getContent())
        ->toContain('••••••••3210')
        ->not->toContain($secret);

    $logFile = storage_path('logs/laravel.log');
    if (file_exists($logFile)) {
        expect(file_get_contents($logFile))->not->toContain($secret);
    }

    expect(SecretRedactor::redact("Auth failed for {$secret}", $secret))
        ->not->toContain($secret)
        ->toContain('[REDACTED]');
});

it('resolves user key first, platform key only if allowed, and throws a clear error otherwise', function (): void {
    $provider = AiProvider::query()->where('slug', Provider::Anthropic->value)->firstOrFail();
    $resolver = app(ApiKeyResolver::class);

    config()->set('ai.providers.anthropic.key', 'sk-ant-platform-key-1111');

    $regularUser = User::factory()->create(['allow_platform_keys' => false]);
    expect(fn () => $resolver->resolve($provider, $regularUser))
        ->toThrow(MissingApiKeyException::class);

    $allowedUser = User::factory()->withPlatformKeys()->create();
    $resolvedPlatform = $resolver->resolve($provider, $allowedUser);
    expect($resolvedPlatform->source)->toBe(KeySource::Platform)
        ->and($resolvedPlatform->secret)->toBe('sk-ant-platform-key-1111');

    app(SaveUserApiKey::class)->handle($allowedUser, $provider, 'sk-ant-user-own-key-2222');
    $resolvedUser = $resolver->resolve($provider, $allowedUser);
    expect($resolvedUser->source)->toBe(KeySource::User)
        ->and($resolvedUser->secret)->toBe('sk-ant-user-own-key-2222');

    $resolvedDemo = $resolver->resolve($provider, null, isGuestDemo: true);
    expect($resolvedDemo->source)->toBe(KeySource::Demo);
});

it('builds runtime on-demand providers without mutating global config and blocks custom URLs', function (): void {
    $provider = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    $user = User::factory()->create();
    app(SaveUserApiKey::class)->handle($user, $provider, 'sk-user-ephemeral-key-4444');

    $resolved = app(ApiKeyResolver::class)->resolve($provider, $user);
    $builder = app(RuntimeProviderBuilder::class);

    $originalConfigKey = config('ai.providers.openai.key');
    $providerName = $builder->build(Provider::OpenAi, $resolved);

    expect($providerName)->toStartWith('runtime_openai_')
        ->and(config('ai.providers.openai.key'))->toBe($originalConfigKey);

    expect(fn () => $builder->assertOfficialEndpointOnly('http://169.254.169.254/latest/meta-data'))
        ->toThrow(InvalidArgumentException::class);

    $builder->flush();
});

it('verifies a stored user key against an SDK fake and marks verified_at', function (): void {
    AnonymousAgent::fake(['OK']);

    $user = User::factory()->create();
    $provider = AiProvider::query()->where('slug', Provider::Gemini->value)->firstOrFail();

    app(SaveUserApiKey::class)->handle($user, $provider, 'AIzaSyFakeTestKeyForVerification12345');

    Livewire::actingAs($user)
        ->test(ApiKeyManager::class)
        ->call('verifyKey', $provider->id)
        ->assertSee('Connected');

    $stored = UserApiKey::query()->where('user_id', $user->id)->where('provider_id', $provider->id)->firstOrFail();
    expect($stored->verified_at)->not->toBeNull();
});

it('forbids other users and admins from viewing or deleting another users API key', function (): void {
    $owner = User::factory()->create();
    $otherUser = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $provider = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();

    $key = app(SaveUserApiKey::class)->handle($owner, $provider, 'sk-owner-private-key-9999');

    expect($owner->can('view', $key))->toBeTrue()
        ->and($otherUser->can('view', $key))->toBeFalse()
        ->and($otherUser->can('delete', $key))->toBeFalse()
        ->and($admin->can('view', $key))->toBeFalse()
        ->and($admin->can('delete', $key))->toBeFalse();
});
