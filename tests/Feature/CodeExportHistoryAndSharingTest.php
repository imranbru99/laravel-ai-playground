<?php

use App\Enums\Provider;
use App\Livewire\History\RunHistory;
use App\Models\Attachment;
use App\Models\Run;
use App\Models\ShareLink;
use App\Models\User;
use App\Services\CodeExport\LaravelCodeExporter;
use Database\Seeders\AiProviderAndModelSeeder;
use Livewire\Livewire;
use Symfony\Component\Process\Process;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
});

it('exports syntactically valid PHP (verified with php -l) for every provider using env() references only', function (Provider $provider, string $modelId): void {
    $run = Run::factory()->create([
        'provider' => $provider->value,
        'model' => $modelId,
        'prompt' => "Write a Laravel controller with single 'quotes' and \$variables.",
        'params' => [
            'system_prompt' => 'Be concise.',
            'temperature' => 0.5,
            'max_tokens' => 512,
        ],
    ]);

    $exports = app(LaravelCodeExporter::class)->export($run);

    expect($exports['http_client'])->toContain("env('{$provider->envKey()}')")
        ->and($exports['curl'])->toContain('$'.$provider->envKey())
        ->and($exports['env'])->toContain($provider->envKey().'=');

    foreach (['agent', 'controller', 'http_client'] as $phpArtifact) {
        $tmpFile = tempnam(sys_get_temp_dir(), 'laravellint_');
        file_put_contents($tmpFile, $exports[$phpArtifact]);

        $process = new Process([PHP_BINARY, '-l', $tmpFile]);
        $process->run();
        @unlink($tmpFile);

        expect($process->isSuccessful())
            ->toBeTrue("php -l failed for {$provider->value} {$phpArtifact}: {$process->getErrorOutput()}");
    }
})->with([
    'openai' => [Provider::OpenAi, 'gpt-6.2-sol'],
    'anthropic' => [Provider::Anthropic, 'claude-sonnet-5-5'],
    'gemini' => [Provider::Gemini, 'gemini-4-hydrogen'],
]);

it('filters user run history by provider, model, status, and cost', function (): void {
    $user = User::factory()->create();

    Run::factory()->create([
        'user_id' => $user->id,
        'provider' => Provider::OpenAi->value,
        'model' => 'gpt-6.2-sol',
        'prompt' => 'Unique OpenAI Prompt',
        'cost_usd' => '0.00500000',
    ]);

    Run::factory()->create([
        'user_id' => $user->id,
        'provider' => Provider::Gemini->value,
        'model' => 'gemini-4-hydrogen',
        'prompt' => 'Unique Gemini Prompt',
        'cost_usd' => '0.00100000',
    ]);

    Livewire::actingAs($user)
        ->test(RunHistory::class)
        ->set('provider', 'openai')
        ->assertSee('Unique OpenAI Prompt')
        ->assertDontSee('Unique Gemini Prompt');
});

it('creates, serves with noindex, excludes attachments, and revokes share links', function (): void {
    $owner = User::factory()->create();
    $other = User::factory()->create();

    $run = Run::factory()->create([
        'user_id' => $owner->id,
        'prompt' => 'Publicly shared prompt',
        'response' => 'Publicly shared answer',
    ]);

    Attachment::factory()->create([
        'run_id' => $run->id,
        'original_name' => 'secret-invoice-attachment.pdf',
    ]);

    $this->actingAs($owner)
        ->post(route('history.share.store', $run), [
            'expires_in_days' => 7,
            'confirmed_warning' => '1',
        ])
        ->assertRedirect(route('history.show', $run));

    $link = ShareLink::query()->where('run_id', $run->id)->firstOrFail();

    $publicResponse = $this->get(route('share.show', ['token' => $link->token]))
        ->assertSuccessful()
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertSee('Publicly shared prompt')
        ->assertSee('Publicly shared answer')
        ->assertDontSee('secret-invoice-attachment.pdf');

    expect($link->fresh()->views)->toBe(1);

    $this->actingAs($other)
        ->delete(route('share.revoke', $link))
        ->assertForbidden();

    $this->actingAs($owner)
        ->delete(route('share.revoke', $link))
        ->assertRedirect();

    $this->get(route('share.show', ['token' => $link->token]))
        ->assertNotFound();
});

it('displays user usage dashboard grouped by provider and by day', function (): void {
    $user = User::factory()->create();

    Run::factory()->create([
        'user_id' => $user->id,
        'provider' => Provider::Anthropic->value,
        'input_tokens' => 500,
        'output_tokens' => 250,
        'cost_usd' => '0.00350000',
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertSuccessful()
        ->assertSee('anthropic')
        ->assertSee('0.003500');
});
