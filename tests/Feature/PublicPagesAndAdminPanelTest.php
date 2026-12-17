<?php

use App\Filament\Pages\PlatformSettings;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Post;
use App\Models\Run;
use App\Models\User;
use App\Services\Security\CaptchaVerifier;
use Database\Seeders\AiProviderAndModelSeeder;
use Database\Seeders\ContentSeeder;
use Database\Seeders\PromptTemplateSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(AiProviderAndModelSeeder::class);
    $this->seed(PromptTemplateSeeder::class);
    $this->seed(ContentSeeder::class);
});

it('serves all public pages, SEO endpoints, live models table, and non-affiliation disclaimer', function (): void {
    $routes = [
        route('home'),
        route('features'),
        route('models.index'),
        route('public.compare'),
        route('public.templates'),
        route('docs'),
        route('blog.index'),
        route('about'),
        route('contact.show'),
        route('privacy'),
        route('terms'),
    ];

    foreach ($routes as $url) {
        $this->get($url)
            ->assertSuccessful()
            ->assertSee('Not affiliated with OpenAI, Anthropic, or Google', false);
    }

    $post = Post::query()->published()->firstOrFail();
    $this->get(route('blog.show', $post->slug))
        ->assertSuccessful()
        ->assertSee($post->title);

    $this->get(route('models.index'))
        ->assertSuccessful()
        ->assertSee('gpt-6.2-sol')
        ->assertSee('claude-sonnet-5-5')
        ->assertSee('gemini-4-hydrogen')
        ->assertSee(AiProviderAndModelSeeder::CHECKED_DATE);

    $this->get(route('privacy'))
        ->assertSuccessful()
        ->assertSee('sent to the AI provider');

    $this->get(route('sitemap'))
        ->assertSuccessful()
        ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
        ->assertSee(route('blog.show', $post->slug));

    $this->get(route('robots'))
        ->assertSuccessful()
        ->assertSee('Disallow: /admin')
        ->assertSee('Disallow: /s/');
});

it('protects contact form against spam and stores valid submissions', function (): void {
    $this->post(route('contact.store'), [
        'name' => 'Spam Bot',
        'email' => 'bot@example.com',
        'subject' => 'Buy now',
        'message' => 'This is spam without a valid captcha.',
        'website' => 'https://spam.invalid',
    ])->assertSessionHasErrors('captcha_answer');

    $challenge = app(CaptchaVerifier::class)->generateChallenge();
    preg_match('/(\d+)\s*\+\s*(\d+)/', $challenge['question'], $m);
    $answer = (int) $m[1] + (int) $m[2];

    $this->post(route('contact.store'), [
        'name' => 'Real Dev',
        'email' => 'dev@example.com',
        'subject' => 'Great tool',
        'message' => 'Really enjoying testing Laravel AI SDK models here.',
        'captcha_token' => $challenge['token'],
        'captcha_answer' => (string) $answer,
    ])->assertRedirect(route('contact.show'));

    expect(ContactMessage::query()->where('email', 'dev@example.com')->exists())->toBeTrue();
});

it('renders admin dashboard, resources, hides user prompts by default, and logs settings updates', function (): void {
    $admin = User::factory()->admin()->create();
    $regular = User::factory()->create();

    Run::factory()->create([
        'user_id' => $regular->id,
        'prompt' => 'CONFIDENTIAL_PRIVATE_USER_PROMPT_XYZ',
        'response' => 'CONFIDENTIAL_PRIVATE_ANSWER_XYZ',
    ]);

    $adminUrls = [
        '/admin',
        '/admin/users',
        '/admin/ai-providers',
        '/admin/ai-models',
        '/admin/prompt-templates',
        '/admin/pages',
        '/admin/posts',
        '/admin/faqs',
        '/admin/contact-messages',
        '/admin/share-links',
        '/admin/runs',
        '/admin/audit-logs',
        '/admin/platform-settings',
    ];

    foreach ($adminUrls as $url) {
        $this->actingAs($admin)->get($url)->assertSuccessful();
        $this->actingAs($regular)->get($url)->assertForbidden();
    }

    // User prompts must not appear in admin run telemetry table when abuse review is disabled
    $this->actingAs($admin)
        ->get('/admin/runs')
        ->assertSuccessful()
        ->assertDontSee('CONFIDENTIAL_PRIVATE_USER_PROMPT_XYZ');

    Livewire::actingAs($admin)
        ->test(PlatformSettings::class)
        ->set('daily_budget_usd', '12.50')
        ->call('save');

    expect(AuditLog::query()->where('action', 'settings.updated')->exists())->toBeTrue();
});
