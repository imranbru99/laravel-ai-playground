<x-layouts.public title="Compare AI Models Side-by-Side" description="Run one prompt concurrently across OpenAI, Anthropic Claude, and Google Gemini with blind voting, latency tracking, and cost comparison.">
    <div class="mx-auto max-w-6xl space-y-10 px-4 py-16 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Side-by-Side Model Comparison</h1>
            <p class="mt-3 text-base text-zinc-600 dark:text-zinc-400">
                Evaluate 2 or 3 models concurrently on the exact same prompt. Each stream runs in isolation with session locks released so one provider error never blocks the remaining columns.
            </p>
            <div class="mt-6">
                <a href="{{ auth()->check() ? route('compare') : route('register') }}" class="btn-primary">Launch Compare Mode</a>
            </div>
        </div>

        <section class="space-y-4">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Sample Comparison Layout</h2>
            <div class="card p-4 text-sm">
                <span class="font-mono text-xs uppercase text-zinc-500">Sample Prompt:</span>
                <p class="mt-1 font-medium text-zinc-900 dark:text-white">Write a Laravel 13 middleware snippet that adds X-Frame-Options: DENY.</p>
            </div>
            <div class="grid gap-4 lg:grid-cols-3">
                @foreach([
                    ['OpenAI', 'badge-openai', 'Fastest', '310 ms', '$0.000420', 'Clean concise middleware class using Closure $next and $response->headers->set(...).'],
                    ['Anthropic Claude', 'badge-anthropic', 'Winner', '440 ms', '$0.000480', 'Adds strict return types, explains CSP frame-ancestors complement, and includes Pest assertion example.'],
                    ['Google Gemini', 'badge-gemini', 'Cheapest', '360 ms', '$0.000310', 'Minimal single-method middleware plus bootstrap/app.php registration line.'],
                ] as [$name, $badge, $highlight, $latency, $cost, $summary])
                    <div class="card flex flex-col p-5">
                        <div class="flex items-center justify-between">
                            <span class="{{ $badge }}">{{ $name }}</span>
                            <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">{{ $highlight }}</span>
                        </div>
                        <p class="mt-4 flex-1 text-sm text-zinc-600 dark:text-zinc-300">{{ $summary }}</p>
                        <div class="mt-4 border-t border-zinc-200 pt-3 font-mono text-xs text-zinc-500 dark:border-zinc-800">
                            {{ $latency }} · {{ $cost }}
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts.public>
