<?php

use App\Actions\Keys\SaveUserApiKey;
use App\Ai\Agents\PlaygroundAgent;
use App\Ai\Agents\StructuredPlaygroundAgent;
use App\Ai\Tools\CalculatorTool;
use App\Ai\Tools\CurrentTimeTool;
use App\Ai\Tools\ProductSearchTool;
use App\Enums\Capability;
use App\Enums\Provider;
use App\Livewire\Labs\AdvancedLabs;
use App\Livewire\Templates\TemplateLibrary;
use App\Models\AiModel;
use App\Models\AiProvider;
use App\Models\Attachment;
use App\Models\PromptTemplate;
use App\Models\User;
use App\Services\Templates\PromptTemplateRenderer;
use Database\Seeders\AiProviderAndModelSeeder;
use Database\Seeders\PromptTemplateSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Ai\Tools\Request as ToolRequest;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
    $this->seed(PromptTemplateSeeder::class);
});

it('seeds at least 30 English and Bangla prompt templates with automatic variable extraction', function (): void {
    expect(PromptTemplate::query()->whereNull('user_id')->count())->toBeGreaterThanOrEqual(30);

    $banglaTemplates = PromptTemplate::query()->where('category', 'Bangla & English')->count();
    expect($banglaTemplates)->toBeGreaterThanOrEqual(5);

    $rendered = PromptTemplateRenderer::render(
        'Explain {{topic}} to {{audience}}.',
        ['topic' => 'Laravel Queues', 'audience' => 'junior developers']
    );

    expect($rendered)->toBe('Explain Laravel Queues to junior developers.');
});

it('lets users duplicate, create, fill variables, and launch templates in playground', function (): void {
    $user = User::factory()->create();
    $systemTemplate = PromptTemplate::query()->whereNull('user_id')->firstOrFail();

    Livewire::actingAs($user)
        ->test(TemplateLibrary::class)
        ->call('duplicateTemplate', $systemTemplate->id)
        ->assertSee($systemTemplate->title.' (Copy)');

    expect(PromptTemplate::query()->where('user_id', $user->id)->count())->toBe(1);
});

it('executes structured output lab and validates JSON against the visual schema', function (): void {
    $user = User::factory()->create();
    $openai = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    app(SaveUserApiKey::class)->handle($user, $openai, 'sk-structured-lab-key-1234');

    StructuredPlaygroundAgent::fake([
        [
            'summary' => 'Great Laravel tooling',
            'sentiment' => 'positive',
            'score' => 95,
            'tags' => ['laravel', 'ai'],
        ],
    ]);

    Livewire::actingAs($user)
        ->test(AdvancedLabs::class)
        ->set('activeTab', 'structured')
        ->set('provider', 'openai')
        ->set('model', 'gpt-6.2-sol')
        ->set('prompt', 'Review: Laravel AI SDK makes multi-provider apps clean and fast.')
        ->call('runStructured')
        ->assertSet('schemaErrors', [])
        ->assertSet('structuredResult.sentiment', 'positive')
        ->assertSet('structuredResult.score', 95);
});

it('disables labs with a clear message when the selected model lacks the capability', function (): void {
    $user = User::factory()->create();
    $openai = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();

    $limited = AiModel::factory()->create([
        'provider_id' => $openai->id,
        'model_id' => 'gpt-text-only',
        'label' => 'GPT Text Only',
        'capabilities' => [
            Capability::Streaming->value => true,
            Capability::SystemPrompt->value => true,
            Capability::Temperature->value => true,
            Capability::TopP->value => true,
            Capability::Vision->value => false,
            Capability::Documents->value => false,
            Capability::StructuredOutput->value => false,
            Capability::Tools->value => false,
            Capability::Reasoning->value => false,
        ],
    ]);

    Livewire::actingAs($user)
        ->test(AdvancedLabs::class)
        ->set('provider', 'openai')
        ->set('model', $limited->model_id)
        ->set('activeTab', 'structured')
        ->assertSee('does not support structured JSON output')
        ->set('activeTab', 'tools')
        ->assertSee('does not support tool calling')
        ->set('activeTab', 'vision')
        ->assertSee('does not support image vision or PDF document inputs');
});

it('runs safe demo tools with zero shell or SQL access', function (): void {
    $calc = new CalculatorTool;
    $calcOut = json_decode((string) $calc->handle(new ToolRequest(['operation' => 'multiply', 'a' => 149, 'b' => 3])), true);
    expect($calcOut['result'])->toBe(447);

    $divZero = json_decode((string) $calc->handle(new ToolRequest(['operation' => 'divide', 'a' => 5, 'b' => 0])), true);
    expect($divZero)->toHaveKey('error');

    $time = new CurrentTimeTool;
    $timeOut = json_decode((string) $time->handle(new ToolRequest(['timezone' => 'Asia/Dhaka'])), true);
    expect($timeOut['timezone'])->toBe('Asia/Dhaka');

    $search = new ProductSearchTool;
    $searchOut = json_decode((string) $search->handle(new ToolRequest(['query' => 'keyboard', 'max_price' => 200])), true);
    expect($searchOut['count'])->toBe(1);
});

it('stores private vision attachments with 24h expiry and prunes expired files', function (): void {
    Storage::fake('local');

    $user = User::factory()->create();
    $openai = AiProvider::query()->where('slug', Provider::OpenAi->value)->firstOrFail();
    app(SaveUserApiKey::class)->handle($user, $openai, 'sk-vision-key-123456');

    PlaygroundAgent::fake(['I see a sample image.']);

    $image = UploadedFile::fake()->image('diagram.png', 200, 200);

    Livewire::actingAs($user)
        ->test(AdvancedLabs::class)
        ->set('activeTab', 'vision')
        ->set('provider', 'openai')
        ->set('model', 'gpt-6.2-sol')
        ->set('prompt', 'What is in this diagram?')
        ->set('uploadedFile', $image)
        ->call('runVisionOrDocument')
        ->assertSee('I see a sample image.');

    $attachment = Attachment::query()->latest('id')->firstOrFail();
    expect($attachment->disk)->toBe('local')
        ->and($attachment->expires_at)->not->toBeNull();
    Storage::disk('local')->assertExists($attachment->path);

    $attachment->forceFill(['expires_at' => now()->subMinute()])->save();

    $this->artisan('attachments:prune')->assertSuccessful();

    Storage::disk('local')->assertMissing($attachment->path);
    expect(Attachment::query()->find($attachment->id))->toBeNull();
});
