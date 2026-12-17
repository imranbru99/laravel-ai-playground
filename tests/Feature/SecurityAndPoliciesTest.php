<?php

use App\Actions\Keys\SaveUserApiKey;
use App\Models\AiProvider;
use App\Models\Attachment;
use App\Models\Comparison;
use App\Models\Conversation;
use App\Models\PromptTemplate;
use App\Models\Run;
use App\Models\ShareLink;
use App\Models\User;
use App\Services\Settings\SettingsStore;
use Database\Seeders\AiProviderAndModelSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Storage;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
    $this->seed(ContentSeeder::class);
});

it('attaches security headers and Content-Security-Policy on web responses', function (): void {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
        ->assertHeader('Content-Security-Policy');
});

it('enforces ownership policies across every user-owned record', function (): void {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $provider = AiProvider::query()->firstOrFail();

    $apiKey = app(SaveUserApiKey::class)->handle($owner, $provider, 'sk-policy-owner-key-123456');
    $conversation = Conversation::factory()->create(['user_id' => $owner->id]);
    $comparison = Comparison::factory()->create(['user_id' => $owner->id]);
    $run = Run::factory()->create(['user_id' => $owner->id, 'conversation_id' => $conversation->id]);
    $template = PromptTemplate::factory()->create(['user_id' => $owner->id, 'is_public' => false]);
    $shareLink = ShareLink::factory()->create(['user_id' => $owner->id, 'run_id' => $run->id]);

    expect($intruder->can('view', $apiKey))->toBeFalse()
        ->and($intruder->can('delete', $apiKey))->toBeFalse()
        ->and($intruder->can('view', $conversation))->toBeFalse()
        ->and($intruder->can('update', $conversation))->toBeFalse()
        ->and($intruder->can('delete', $conversation))->toBeFalse()
        ->and($intruder->can('view', $comparison))->toBeFalse()
        ->and($intruder->can('update', $comparison))->toBeFalse()
        ->and($intruder->can('view', $run))->toBeFalse()
        ->and($intruder->can('delete', $run))->toBeFalse()
        ->and($intruder->can('view', $template))->toBeFalse()
        ->and($intruder->can('update', $template))->toBeFalse()
        ->and($intruder->can('delete', $template))->toBeFalse()
        ->and($intruder->can('delete', $shareLink))->toBeFalse();

    $this->actingAs($intruder)->get(route('history.show', $run))->assertForbidden();
    $this->actingAs($intruder)->get(route('runs.export-code', $run))->assertForbidden();
    $this->actingAs($intruder)->get(route('conversations.export.markdown', $conversation))->assertForbidden();
    $this->actingAs($intruder)->get(route('conversations.export.json', $conversation))->assertForbidden();
    $this->actingAs($intruder)->delete(route('share.revoke', $shareLink))->assertForbidden();
});

it('purges old runs and attachment files according to configurable data retention days', function (): void {
    Storage::fake('local');

    app(SettingsStore::class)->set('data_retention_days', 30, 'privacy');

    $oldRun = Run::factory()->create(['created_at' => now()->subDays(45)]);
    $recentRun = Run::factory()->create(['created_at' => now()->subDays(5)]);

    Storage::disk('local')->put('attachments/old.png', 'bytes');
    Attachment::factory()->create([
        'run_id' => $oldRun->id,
        'disk' => 'local',
        'path' => 'attachments/old.png',
    ]);

    $this->artisan('data:prune-retention')->assertSuccessful();

    expect(Run::query()->find($oldRun->id))->toBeNull()
        ->and(Run::query()->find($recentRun->id))->not->toBeNull();
    Storage::disk('local')->assertMissing('attachments/old.png');
});

it('removes a users runs and private attachment files upon account deletion', function (): void {
    Storage::fake('local');

    $user = User::factory()->create(['password' => 'DeleteMe123!']);
    $run = Run::factory()->create(['user_id' => $user->id]);

    Storage::disk('local')->put('attachments/user-doc.pdf', 'pdf-bytes');
    Attachment::factory()->create([
        'run_id' => $run->id,
        'disk' => 'local',
        'path' => 'attachments/user-doc.pdf',
    ]);

    $this->actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'DeleteMe123!'])
        ->assertRedirect(route('home'));

    expect(User::query()->find($user->id))->toBeNull()
        ->and(Run::query()->find($run->id))->toBeNull();
    Storage::disk('local')->assertMissing('attachments/user-doc.pdf');
});

it('seeds demo users, conversations, and comparisons cleanly via DemoSeeder', function (): void {
    $this->seed(DemoSeeder::class);

    expect(User::query()->where('email', 'admin@example.com')->exists())->toBeTrue()
        ->and(User::query()->where('email', 'demo@example.com')->exists())->toBeTrue()
        ->and(Conversation::query()->count())->toBeGreaterThanOrEqual(1)
        ->and(Comparison::query()->count())->toBeGreaterThanOrEqual(1);
});
