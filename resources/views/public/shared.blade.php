<x-layouts.public title="Shared AI Result" :noindex="true">
    <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <span class="rounded-full bg-zinc-200 px-2.5 py-0.5 text-xs font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">Shared read-only snapshot · noindex</span>
                <h1 class="mt-2 text-2xl font-bold text-zinc-900 dark:text-white">Shared Playground Result</h1>
                <p class="mt-1 text-xs text-zinc-500">Attachments are always excluded from shared snapshots.</p>
            </div>
            <a href="{{ route('register') }}" class="btn-primary text-xs">Try it yourself</a>
        </div>

        @if($link->run)
            @php $run = $link->run; @endphp
            <article class="card space-y-5 p-6">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                    <code class="font-mono text-xs text-zinc-700 dark:text-zinc-300">{{ $run->model }}</code>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Prompt</h2>
                    <p class="mt-2 whitespace-pre-wrap text-sm text-zinc-900 dark:text-zinc-100">{{ $run->prompt }}</p>
                </div>

                <div class="border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Response</h2>
                    @if($run->response)
                        <div class="prose prose-sm prose-zinc dark:prose-invert mt-2 max-w-none">
                            {!! $markdown->render($run->response) !!}
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap gap-4 border-t border-zinc-200 pt-3 font-mono text-xs text-zinc-500 dark:border-zinc-800">
                    <span>in: {{ $run->input_tokens ?? 'n/a' }} tok</span>
                    <span>out: {{ $run->output_tokens ?? 'n/a' }} tok</span>
                    <span>cost: {{ $run->formattedCost() }}</span>
                    <span>latency: {{ $run->latency_ms ?? 'n/a' }} ms</span>
                </div>
            </article>
        @elseif($link->comparison)
            <div class="space-y-4">
                <div class="card p-5">
                    <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Shared Prompt</h2>
                    <p class="mt-2 whitespace-pre-wrap text-sm text-zinc-900 dark:text-zinc-100">{{ $link->comparison->prompt }}</p>
                </div>
                <div class="grid gap-4 lg:grid-cols-3">
                    @foreach($link->comparison->runs as $run)
                        <article class="card space-y-3 p-5">
                            <div class="flex items-center gap-2">
                                <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                                <code class="font-mono text-xs">{{ $run->model }}</code>
                            </div>
                            <div class="prose prose-sm prose-zinc dark:prose-invert max-w-none">
                                {!! $markdown->render((string) ($run->response ?? '')) !!}
                            </div>
                            <p class="border-t border-zinc-200 pt-2 font-mono text-[11px] text-zinc-500 dark:border-zinc-800">
                                {{ $run->formattedCost() }} · {{ $run->latency_ms ?? 'n/a' }} ms
                            </p>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.public>
