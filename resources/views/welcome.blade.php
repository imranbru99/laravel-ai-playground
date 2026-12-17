<x-layouts.public
    title="Test, Compare & Learn OpenAI, Claude & Gemini in Laravel"
    description="Production-ready Laravel AI Playground to test, stream, and compare OpenAI, Anthropic Claude, and Google Gemini models and export runnable Laravel code."
    :jsonLd="$jsonLd"
>
    {{-- Hero --}}
    <section class="border-b border-zinc-200 bg-white dark:border-zinc-800 dark:bg-zinc-950">
        <div class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24">
            <div class="mx-auto max-w-3xl text-center">
                <div class="mb-6 flex flex-wrap items-center justify-center gap-2">
                    <span class="badge-openai">OpenAI</span>
                    <span class="badge-anthropic">Anthropic Claude</span>
                    <span class="badge-gemini">Google Gemini</span>
                </div>
                <h1 class="text-4xl font-bold tracking-tight text-zinc-900 sm:text-5xl dark:text-white">
                    Test, compare, and ship AI models with Laravel
                </h1>
                <p class="mt-6 text-lg leading-relaxed text-zinc-600 dark:text-zinc-300">
                    Stream OpenAI, Anthropic Claude, and Google Gemini side-by-side through the official Laravel AI SDK. Bring your own encrypted keys, measure tokens, latency, and estimated cost, and copy runnable Laravel code.
                </p>
                <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                    @auth
                        <a href="{{ route('playground') }}" class="btn-primary px-6 py-3 text-base">Open Playground</a>
                        <a href="{{ route('compare') }}" class="btn-secondary px-6 py-3 text-base">Compare Models</a>
                    @else
                        <a href="{{ route('register') }}" class="btn-primary px-6 py-3 text-base">Create free account</a>
                        <a href="{{ route('models.index') }}" class="btn-secondary px-6 py-3 text-base">Browse live models &amp; pricing</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    {{-- Optional Live Guest Demo Widget --}}
    <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="card p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-bold text-zinc-900 dark:text-white">Live Demo Widget</h2>
                    <p class="text-xs text-zinc-500">Try a fast low-cost model directly, or sign in to use your own API keys with full streaming.</p>
                </div>
                <span class="rounded-full px-2.5 py-0.5 font-mono text-xs {{ $demoEnabled ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' : 'bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-400' }}">
                    {{ $demoEnabled ? 'Demo enabled' : 'BYOK mode' }}
                </span>
            </div>

            @if($demoEnabled && $demoModels->isNotEmpty() && $challenge)
                <form
                    class="mt-5 space-y-4"
                    onsubmit="event.preventDefault(); runGuestDemo(this);"
                >
                    <input type="text" name="website" tabindex="-1" autocomplete="off" class="hidden" aria-hidden="true">
                    <input type="hidden" name="captcha_token" value="{{ $challenge['token'] }}">

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Demo model</label>
                            <select name="model_id" class="input-field mt-1 font-mono text-xs">
                                @foreach($demoModels as $m)
                                    <option value="{{ $m->id }}">{{ $m->provider->name }} — {{ $m->label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Security check: {{ $challenge['question'] }}</label>
                            <input type="text" name="captcha_answer" required placeholder="Answer" class="input-field mt-1 font-mono text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Prompt (max 600 chars)</label>
                        <textarea name="prompt" rows="2" maxlength="600" required placeholder="Explain Laravel middleware in two crisp sentences." class="input-field mt-1"></textarea>
                    </div>

                    <button type="submit" class="btn-primary text-xs">Run demo prompt</button>
                    <div id="guest-demo-output" class="hidden rounded-lg border border-zinc-200 bg-zinc-50 p-4 text-sm dark:border-zinc-800 dark:bg-zinc-950"></div>
                </form>
                <script>
                    async function runGuestDemo(form) {
                        const out = document.getElementById('guest-demo-output');
                        out.classList.remove('hidden');
                        out.textContent = 'Running…';
                        const fd = new FormData(form);
                        const res = await fetch('{{ route('demo.run') }}', {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                            },
                            body: fd,
                        });
                        const data = await res.json();
                        out.textContent = res.ok
                            ? data.response + '\n\n[' + data.model + ' · ' + (data.latency_ms ?? 0) + ' ms · ' + data.cost_label + ']'
                            : (data.message || 'Demo request failed.');
                    }
                </script>
            @else
                <div class="mt-4 flex flex-col items-start justify-between gap-4 rounded-lg bg-zinc-50 p-4 sm:flex-row sm:items-center dark:bg-zinc-950">
                    <p class="text-sm text-zinc-600 dark:text-zinc-400">
                        Public unauthenticated demo runs are currently paused. Create a free account and plug in your OpenAI, Anthropic, or Gemini key to run full streaming chats, comparisons, and labs.
                    </p>
                    <a href="{{ route('register') }}" class="btn-primary shrink-0 text-xs">Start with BYOK</a>
                </div>
            @endif
        </div>
    </section>

    {{-- Three Providers --}}
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <h2 class="text-center text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Three Frontier Providers, One Unified Laravel SDK</h2>
        <div class="mt-8 grid gap-6 md:grid-cols-3">
            @foreach($providers as $provider)
                @php $enum = $provider->providerEnum(); @endphp
                <div class="card p-6">
                    <span class="{{ $enum?->badgeClass() ?? 'badge-openai' }}">{{ $provider->name }}</span>
                    <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">{{ $provider->models->count() }} enabled models configured in the database.</p>
                    <ul class="mt-4 space-y-1.5 font-mono text-xs text-zinc-700 dark:text-zinc-300">
                        @foreach($provider->models->take(4) as $model)
                            <li class="flex items-center justify-between gap-2">
                                <span class="truncate">{{ $model->model_id }}</span>
                                <span class="text-zinc-500">${{ number_format((float) $model->input_price_per_mtok, 2) }}/${{ number_format((float) $model->output_price_per_mtok, 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Features + Code Export Preview --}}
    <section class="border-y border-zinc-200 bg-white py-16 dark:border-zinc-800 dark:bg-zinc-900/30">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:items-center lg:px-8">
            <div class="space-y-4">
                <h2 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">From Prompt Experiment to Production Laravel Code</h2>
                <p class="text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">
                    Every run inside Laravel AI Playground generates syntax-checked PHP code for the official <code class="font-mono">laravel/ai</code> SDK, an SSE streaming controller, a plain <code class="font-mono">Http::</code> client call, cURL, and <code class="font-mono">.env</code> keys.
                </p>
                <ul class="space-y-2 text-sm text-zinc-700 dark:text-zinc-300">
                    <li>• Concurrent 2- or 3-model Compare Mode with Blind Voting</li>
                    <li>• Visual Structured Output JSON Schema Builder</li>
                    <li>• Sandboxed Tool Calling, Vision &amp; 24h Auto-Purged PDF Labs</li>
                    <li>• 30+ English &amp; Bangla Prompt Templates with auto-variable forms</li>
                </ul>
                <div class="pt-2">
                    <a href="{{ route('features') }}" class="btn-secondary text-xs">Explore all features</a>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-zinc-800 bg-zinc-950 shadow-lg">
                <div class="border-b border-zinc-800 px-4 py-2 font-mono text-xs text-zinc-400">app/Ai/Agents/ExportedPlaygroundAgent.php</div>
                <pre class="overflow-x-auto p-5 font-mono text-xs leading-relaxed text-zinc-100"><code>&lt;?php

namespace App\Ai\Agents;

use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Promptable;

class ExportedPlaygroundAgent implements Agent
{
    use Promptable;

    public function instructions(): string
    {
        return 'You are a principal Laravel architect.';
    }
}</code></pre>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    @if($faqs->isNotEmpty())
        <section class="mx-auto max-w-4xl px-4 py-16 sm:px-6 lg:px-8">
            <h2 class="text-center text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Frequently Asked Questions</h2>
            <div class="mt-8 space-y-4">
                @foreach($faqs as $faq)
                    <details class="card group p-5">
                        <summary class="cursor-pointer list-none font-semibold text-zinc-900 dark:text-white">{{ $faq->question }}</summary>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-600 dark:text-zinc-400">{{ $faq->answer }}</p>
                    </details>
                @endforeach
            </div>
        </section>
    @endif

    {{-- CTA --}}
    <section class="mx-auto max-w-5xl px-4 pb-16 sm:px-6 lg:px-8">
        <div class="card bg-indigo-600 p-8 text-center text-white dark:bg-indigo-700">
            <h2 class="text-2xl font-bold">Ready to compare models with your own keys?</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-indigo-100">Encrypted BYOK storage, live SSE streaming, and copy-paste Laravel code in minutes.</p>
            <div class="mt-6 flex justify-center gap-3">
                <a href="{{ route('register') }}" class="rounded-lg bg-white px-5 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Create free account</a>
                <a href="{{ route('docs') }}" class="rounded-lg border border-indigo-400 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-500">Read docs</a>
            </div>
        </div>
    </section>
</x-layouts.public>
