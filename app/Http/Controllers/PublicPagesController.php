<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Post;
use App\Models\PromptTemplate;
use App\Services\Playground\SafeMarkdownRenderer;
use App\Services\Registry\ModelRegistry;
use App\Services\Security\CaptchaVerifier;
use App\Services\Settings\SettingsStore;
use App\Services\Usage\BudgetAndLimitGuard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPagesController extends Controller
{
    public function __construct(
        private readonly ModelRegistry $registry,
        private readonly SettingsStore $settings,
        private readonly CaptchaVerifier $captcha,
        private readonly SafeMarkdownRenderer $markdown,
        private readonly BudgetAndLimitGuard $guard,
    ) {}

    public function home(): View
    {
        $providers = $this->registry->enabledProviders();
        $demoEnabled = $this->settings->getBool('demo_enabled', false);
        $demoModels = $demoEnabled ? $this->registry->demoModels() : collect();
        $faqs = Faq::query()->where('published', true)->orderBy('sort')->get();
        $challenge = $demoEnabled ? $this->captcha->generateChallenge() : null;

        return view('welcome', [
            'providers' => $providers,
            'demoEnabled' => $demoEnabled,
            'demoModels' => $demoModels,
            'faqs' => $faqs,
            'challenge' => $challenge,
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'SoftwareApplication',
                'name' => $this->settings->getString('site_name', 'Laravel AI Playground'),
                'applicationCategory' => 'DeveloperApplication',
                'operatingSystem' => 'Web',
                'description' => $this->settings->getString('site_tagline'),
                'url' => url('/'),
            ],
        ]);
    }

    public function features(): View
    {
        return view('public.features');
    }

    public function models(): View
    {
        $providers = $this->registry->enabledProviders();

        return view('public.models', [
            'providers' => $providers,
        ]);
    }

    public function compare(): View
    {
        return view('public.compare', [
            'providers' => $this->registry->enabledProviders(),
        ]);
    }

    public function templates(Request $request): View
    {
        $category = $request->string('category')->trim()->toString();
        $search = $request->string('q')->trim()->toString();

        $templates = PromptTemplate::query()
            ->where('is_public', true)
            ->when($category !== '', fn ($q) => $q->where('category', $category))
            ->when($search !== '', function ($q) use ($search): void {
                $term = '%'.$search.'%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('body', 'like', $term));
            })
            ->orderBy('category')
            ->orderBy('title')
            ->paginate(18)
            ->withQueryString();

        $categories = PromptTemplate::query()
            ->where('is_public', true)
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        return view('public.templates', [
            'templates' => $templates,
            'categories' => $categories,
            'activeCategory' => $category,
            'search' => $search,
        ]);
    }

    public function docs(): View
    {
        return view('public.docs', [
            'providers' => $this->registry->enabledProviders(),
        ]);
    }

    public function blogIndex(): View
    {
        $posts = Post::query()
            ->published()
            ->latest('published_at')
            ->paginate(10);

        return view('public.blog.index', [
            'posts' => $posts,
        ]);
    }

    public function blogShow(string $slug): View
    {
        $post = Post::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        return view('public.blog.show', [
            'post' => $post,
            'renderedBody' => $this->markdown->render($post->body),
            'jsonLd' => [
                '@context' => 'https://schema.org',
                '@type' => 'Article',
                'headline' => $post->title,
                'description' => $post->meta_description ?: $post->excerpt,
                'datePublished' => $post->published_at?->toIso8601String(),
                'dateModified' => $post->updated_at?->toIso8601String(),
                'url' => route('blog.show', $post->slug),
            ],
        ]);
    }

    public function page(string $slug): View
    {
        $page = Page::query()
            ->where('slug', $slug)
            ->where('published', true)
            ->firstOrFail();

        return view('public.page', [
            'page' => $page,
            'renderedBody' => $this->markdown->render($page->body),
        ]);
    }

    public function contactShow(): View
    {
        return view('public.contact', [
            'challenge' => $this->captcha->generateChallenge(),
        ]);
    }

    public function contactStore(Request $request): RedirectResponse
    {
        if (! $this->captcha->verify($request)) {
            return back()
                ->withInput()
                ->withErrors(['captcha_answer' => 'Spam check failed. Please solve the security question accurately.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'subject' => ['required', 'string', 'max:200'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        ContactMessage::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'ip_hash' => $this->guard->hashIp($request->ip()),
            'status' => 'new',
        ]);

        return redirect()->route('contact.show')->with('status', 'Thanks for reaching out. Your message has been received.');
    }
}
