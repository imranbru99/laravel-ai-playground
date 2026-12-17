<x-layouts.public title="Documentation" description="Getting started with Laravel AI Playground, obtaining OpenAI, Anthropic, and Gemini API keys, code examples, and BYOK security.">
    <div class="mx-auto max-w-4xl space-y-10 px-4 py-16 sm:px-6 lg:px-8">
        <div>
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Documentation</h1>
            <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">Everything you need to connect your API keys and export clean Laravel AI SDK code.</p>
        </div>

        <section class="card space-y-3 p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">1. Getting Started</h2>
            <ol class="list-decimal space-y-1.5 pl-5 text-sm text-zinc-600 dark:text-zinc-300">
                <li>Create an account and verify your email address.</li>
                <li>Open <strong>API Keys</strong> and save your OpenAI, Anthropic, and/or Google Gemini API keys.</li>
                <li>Click <strong>Verify key</strong> to run a minimal connectivity check.</li>
                <li>Open <strong>Playground</strong>, <strong>Compare</strong>, or <strong>Advanced Labs</strong> and stream responses live.</li>
            </ol>
        </section>

        <section class="card space-y-4 p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">2. How to Get Each Provider API Key</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                @foreach($providers as $provider)
                    @php $enum = $provider->providerEnum(); @endphp
                    <div class="rounded-lg border border-zinc-200 p-4 dark:border-zinc-800">
                        <span class="{{ $enum?->badgeClass() ?? 'badge-openai' }}">{{ $provider->name }}</span>
                        <p class="mt-2 font-mono text-xs text-zinc-500">{{ $enum?->envKey() }}</p>
                        @if($enum)
                            <a href="{{ $enum->keyDocsUrl() }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-block text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                Open provider console →
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>

        <section class="card space-y-3 p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">3. Security Architecture</h2>
            <ul class="list-disc space-y-1.5 pl-5 text-sm text-zinc-600 dark:text-zinc-300">
                <li><strong>Encryption at rest:</strong> Stored keys use Laravel's authenticated `encrypted` cast. Only the last four characters are retained for display.</li>
                <li><strong>On-demand runtime providers:</strong> Per-user keys are passed via `AiManager::build()` without ever mutating global config.</li>
                <li><strong>SSRF prevention:</strong> Custom user base URLs are disallowed; requests only target official provider endpoints.</li>
                <li><strong>Sanitized output:</strong> All rendered AI Markdown passes through strict HTML stripping and Symfony's HTML sanitizer.</li>
            </ul>
        </section>
    </div>
</x-layouts.public>
