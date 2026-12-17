<x-layouts.app title="Laravel Code Export">
    <div class="mx-auto max-w-5xl space-y-6" x-data="{ tab: 'agent', copied: '' }">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Export Runnable Laravel Code</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
                    Generated for <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                    <code class="font-mono text-xs">{{ $run->model }}</code>. API keys only appear as <code class="font-mono">env()</code> references.
                </p>
            </div>
            <a href="{{ route('history.show', $run) }}" class="btn-secondary text-xs">Back to Run Details</a>
        </div>

        <div class="flex flex-wrap gap-2">
            @foreach([
                'agent' => 'Laravel AI SDK Agent',
                'controller' => 'Streaming Controller',
                'http_client' => 'Plain Http:: Client',
                'curl' => 'cURL',
                'env' => '.env Lines',
            ] as $key => $label)
                <button
                    type="button"
                    @click="tab = '{{ $key }}'"
                    :class="tab === '{{ $key }}' ? 'bg-indigo-600 text-white' : 'bg-white text-zinc-700 border border-zinc-200 dark:bg-zinc-900 dark:text-zinc-300 dark:border-zinc-800'"
                    class="rounded-lg px-3.5 py-2 text-xs font-semibold transition"
                >
                    {{ $label }}
                </button>
            @endforeach
        </div>

        @foreach($exports as $key => $code)
            <section x-show="tab === '{{ $key }}'" x-cloak class="card overflow-hidden">
                <div class="flex items-center justify-between border-b border-zinc-200 bg-zinc-50 px-4 py-2.5 dark:border-zinc-800 dark:bg-zinc-900">
                    <span class="font-mono text-xs font-semibold uppercase text-zinc-600 dark:text-zinc-300">{{ $key }}</span>
                    <button
                        type="button"
                        @click="navigator.clipboard.writeText($refs['code_{{ $key }}'].innerText); copied = '{{ $key }}'; setTimeout(() => copied = '', 2000)"
                        class="btn-secondary py-1 text-xs"
                    >
                        <span x-show="copied !== '{{ $key }}'">Copy</span>
                        <span x-show="copied === '{{ $key }}'" class="text-emerald-600">Copied!</span>
                    </button>
                </div>
                <pre x-ref="code_{{ $key }}" class="overflow-x-auto bg-zinc-950 p-5 font-mono text-xs leading-relaxed text-zinc-100">{{ $code }}</pre>
            </section>
        @endforeach
    </div>
</x-layouts.app>
