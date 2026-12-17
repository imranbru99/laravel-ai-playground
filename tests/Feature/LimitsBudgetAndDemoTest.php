<?php

use App\Ai\Agents\PlaygroundAgent;
use App\Enums\KeySource;
use App\Exceptions\BudgetExceededException;
use App\Exceptions\RateLimitExceededException;
use App\Models\AiModel;
use App\Models\BudgetBucket;
use App\Models\Run;
use App\Models\User;
use App\Notifications\BudgetCapReachedNotification;
use App\Services\Security\CaptchaVerifier;
use App\Services\Settings\SettingsStore;
use App\Services\Usage\BudgetAndLimitGuard;
use Database\Seeders\AiProviderAndModelSeeder;
use Illuminate\Support\Facades\Notification;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
});

it('prevents concurrent or repeated platform reservations from exceeding daily budget cap and notifies admins', function (): void {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $settings = app(SettingsStore::class);
    $settings->set('daily_budget_usd', '1.00', 'budgets');
    $settings->set('monthly_budget_usd', '10.00', 'budgets');

    $guard = app(BudgetAndLimitGuard::class);

    // Simulate 5 parallel reservation attempts of $0.40 against a $1.00 daily cap -> at most 2 can succeed ($0.80 <= $1.00).
    $reservations = [];
    $blocked = 0;

    for ($i = 0; $i < 5; $i++) {
        try {
            $reservations[] = $guard->reservePlatformBudget(KeySource::Platform, '0.40000000');
        } catch (BudgetExceededException) {
            $blocked++;
        }
    }

    expect(count($reservations))->toBe(2)
        ->and($blocked)->toBe(3);

    $dailyBucket = BudgetBucket::query()->where('period_key', 'daily:'.now()->format('Y-m-d'))->firstOrFail();
    expect((float) $dailyBucket->reserved_usd)->toBe(0.8);

    // Admin alert sent exactly once for this period
    Notification::assertSentToTimes($admin, BudgetCapReachedNotification::class, 1);

    // Settle first reservation with $0.15 actual cost -> reserved drops to $0.40, spent becomes $0.15
    $guard->settlePlatformBudget($reservations[0], '0.15000000');
    $dailyBucket->refresh();

    expect((float) $dailyBucket->reserved_usd)->toBe(0.4)
        ->and((float) $dailyBucket->spent_usd)->toBe(0.15);

    // Now total committed is $0.55 so one more $0.40 reservation succeeds ($0.95 <= $1.00), while another $0.40 still blocks!
    $third = $guard->reservePlatformBudget(KeySource::Platform, '0.40000000');
    expect($third)->not->toBeNull();
    expect(fn () => $guard->reservePlatformBudget(KeySource::Platform, '0.40000000'))
        ->toThrow(BudgetExceededException::class);
});

it('enforces per-user daily run limits and concurrent stream limits', function (): void {
    $user = User::factory()->create(['daily_run_limit' => 2]);
    Run::factory()->count(2)->create(['user_id' => $user->id]);

    $guard = app(BudgetAndLimitGuard::class);

    expect(fn () => $guard->checkRateAndDailyLimits($user, '127.0.0.1'))
        ->toThrow(RateLimitExceededException::class);

    app(SettingsStore::class)->set('max_concurrent_streams_per_user', 2, 'limits');
    $slot1 = $guard->acquireStreamSlot($user);
    $slot2 = $guard->acquireStreamSlot($user);

    expect(fn () => $guard->acquireStreamSlot($user))
        ->toThrow(RateLimitExceededException::class);

    $guard->releaseStreamSlot($slot1);
    $slot3 = $guard->acquireStreamSlot($user);
    expect($slot3)->not->toBeNull();

    $guard->releaseStreamSlot($slot2);
    $guard->releaseStreamSlot($slot3);
});

it('keeps guest demo disabled by default, requires captcha, restricts to cheap demo models, and caps per-IP runs', function (): void {
    $demoModel = AiModel::query()->where('is_demo_allowed', true)->firstOrFail();
    $expensiveModel = AiModel::query()->where('is_demo_allowed', false)->firstOrFail();

    // Off by default -> 403
    $this->postJson(route('demo.run'), [
        'model_id' => $demoModel->id,
        'prompt' => 'Hello',
    ])->assertForbidden();

    // Enable guest demo
    $settings = app(SettingsStore::class);
    $settings->set('demo_enabled', true, 'demo');
    $settings->set('demo_runs_per_ip_per_day', 1, 'demo');
    config()->set("ai.providers.{$demoModel->provider->slug}.key", 'sk-demo-platform-key-1234');

    // Missing captcha -> 422
    $this->postJson(route('demo.run'), [
        'model_id' => $demoModel->id,
        'prompt' => 'Hello',
    ])->assertUnprocessable();

    $challenge = app(CaptchaVerifier::class)->generateChallenge();
    preg_match('/(\d+)\s*\+\s*(\d+)/', $challenge['question'], $m);
    $answer = (int) $m[1] + (int) $m[2];

    // Expensive non-demo model -> 403
    $this->postJson(route('demo.run'), [
        'model_id' => $expensiveModel->id,
        'prompt' => 'Hello',
        'captcha_token' => $challenge['token'],
        'captcha_answer' => (string) $answer,
    ])->assertForbidden();

    // Valid demo call -> 200
    PlaygroundAgent::fake(['Demo reply from cheap model']);

    $this->postJson(route('demo.run'), [
        'model_id' => $demoModel->id,
        'prompt' => 'Say hi',
        'captcha_token' => $challenge['token'],
        'captcha_answer' => (string) $answer,
    ])->assertSuccessful()
        ->assertJsonPath('response', 'Demo reply from cheap model');

    // Second run same IP -> 429
    $this->postJson(route('demo.run'), [
        'model_id' => $demoModel->id,
        'prompt' => 'Second try',
        'captcha_token' => $challenge['token'],
        'captcha_answer' => (string) $answer,
    ])->assertStatus(429);
});
