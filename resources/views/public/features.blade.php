<x-layouts.public title="Features" description="Every module inside Laravel AI Playground: streaming chat, side-by-side compare, prompt library, structured output, tools, vision, and Laravel code export.">
    <div class="mx-auto max-w-6xl space-y-12 px-4 py-16 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Every Module Explained</h1>
            <p class="mt-3 text-base text-zinc-600 dark:text-zinc-400">Built end-to-end on Laravel 13, the official Laravel AI SDK, Livewire 4, and Filament 5.</p>
        </div>

        <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
            @foreach([
                ['Streaming Playground', 'Three-panel workspace with Server-Sent Events streaming, capability-aware parameters, safe Markdown rendering, multi-turn history, regenerate, edit & resend, and Markdown/JSON export.'],
                ['Concurrent Compare Mode', 'Send one prompt to 2 or 3 models simultaneously over independent SSE streams. Automatic Fastest and Cheapest badges plus Blind Mode voting.'],
                ['Encrypted BYOK Vault', 'Store your own OpenAI, Anthropic, and Google Gemini API keys encrypted at rest. Runtime on-demand providers never mutate global config and never leak keys to logs or the browser.'],
                ['Prompt Library (EN & Bangla)', '30+ curated system templates across Laravel, Coding, Writing, Marketing, Data Extraction, and Bangla/English with automatic {{variable}} forms.'],
                ['Advanced Labs', 'Visual Structured Output JSON schema builder with validation, safe sandboxed Tool Calling trace viewer, and Vision/PDF upload on private disk with 24h auto-purge.'],
                ['Runnable Laravel Code Export', 'Export any run as a syntax-verified Laravel AI SDK Agent class, SSE Controller, plain Http:: client snippet, cURL command, and .env keys.'],
                ['History, Sharing & Analytics', 'Filterable run history, revocable noindex share links (attachments excluded), and per-provider / daily token and cost dashboards.'],
                ['Atomic Budget & Rate Guards', 'Redis/cache rate limits, per-user daily caps, concurrent stream limits, and atomic reserve-then-settle platform budget enforcement.'],
                ['Admin & Privacy Controls', 'Filament 5 admin panel for providers, models, pricing, content, and settings. Admins cannot view user API keys; abuse prompt views require explicit opt-in and are audit-logged.'],
            ] as [$heading, $copy])
                <article class="card p-6">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-white">{{ $heading }}</h2>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $copy }}</p>
                </article>
            @endforeach
        </div>
    </div>
</x-layouts.public>
