<div
    class="space-y-6"
    x-data="{
        running: false,
        columns: [],
        controllers: [],
        async runComparison() {
            if (this.running) return;
            const comparisonId = await $wire.startComparison();
            if (!comparisonId) return;

            this.running = true;
            const targets = $wire.targets;
            this.columns = targets.map((target, idx) => ({
                index: idx,
                provider: target.provider,
                model: target.model,
                text: '',
                error: '',
                done: false,
                meta: null,
            }));
            this.controllers = targets.map(() => new AbortController());

            const csrf = document.querySelector('meta[name=csrf-token]').content;

            // Fire independent concurrent SSE requests; one failure never stops the others.
            await Promise.allSettled(targets.map(async (target, idx) => {
                try {
                    const res = await fetch('{{ route('playground.stream') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'text/event-stream',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({
                            provider: target.provider,
                            model: target.model,
                            prompt: $wire.prompt,
                            system_prompt: $wire.systemPrompt || null,
                            comparison_id: comparisonId,
                            mode: 'compare',
                            temperature: $wire.temperature !== '' && $wire.temperature !== null ? Number($wire.temperature) : null,
                            max_tokens: Number($wire.maxTokens) || 1024,
                        }),
                        signal: this.controllers[idx].signal,
                    });

                    if (!res.ok || !res.body) {
                        this.columns[idx].error = 'Request failed (' + res.status + ')';
                        this.columns[idx].done = true;
                        return;
                    }

                    const reader = res.body.getReader();
                    const decoder = new TextDecoder();
                    let buffer = '';

                    while (true) {
                        const { value, done } = await reader.read();
                        if (done) break;
                        buffer += decoder.decode(value, { stream: true });
                        const chunks = buffer.split('\n\n');
                        buffer = chunks.pop() || '';

                        for (const chunk of chunks) {
                            let eventName = 'message';
                            let dataStr = '';
                            for (const line of chunk.split('\n')) {
                                if (line.startsWith('event:')) eventName = line.slice(6).trim();
                                if (line.startsWith('data:')) dataStr += line.slice(5).trim();
                            }
                            if (!dataStr) continue;
                            const data = JSON.parse(dataStr);
                            if (eventName === 'delta' && data.delta) {
                                this.columns[idx].text += data.delta;
                            } else if (eventName === 'error') {
                                this.columns[idx].error = data.message || 'Provider error';
                            } else if (eventName === 'done') {
                                this.columns[idx].meta = data;
                                this.columns[idx].done = true;
                            }
                        }
                    }
                } catch (err) {
                    if (err.name !== 'AbortError') {
                        this.columns[idx].error = err.message || 'Stream error';
                    }
                    this.columns[idx].done = true;
                }
            }));

            this.running = false;
            await $wire.refreshComparison();
        },
        stopAll() {
            this.controllers.forEach((c) => c.abort());
        }
    }"
>
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Compare Models Side-by-Side</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Run one prompt concurrently across 2 or 3 models. Each stream is isolated so one error never stops the others.</p>
        </div>

        <label class="flex items-center gap-2 rounded-lg border border-zinc-200 bg-white px-3 py-2 text-sm dark:border-zinc-800 dark:bg-zinc-900">
            <input type="checkbox" wire:model.live="blindMode" class="rounded border-zinc-300 text-indigo-600 focus:ring-indigo-500">
            <span>Blind mode (hide model names until vote)</span>
        </label>
    </div>

    <section class="card space-y-4 p-5">
        <div class="grid gap-3 md:grid-cols-3">
            @foreach($targets as $index => $target)
                <div wire:key="target-{{ $index }}" class="flex items-center gap-2">
                    <select
                        class="input-field font-mono text-xs"
                        wire:change="updateTargetModel({{ $index }}, $event.target.value)"
                    >
                        @foreach($allModels as $m)
                            @php $val = $m->provider->slug.'|'.$m->model_id; @endphp
                            <option value="{{ $val }}" @selected($target['provider'] === $m->provider->slug && $target['model'] === $m->model_id)>
                                {{ $m->provider->name }} — {{ $m->label }}
                            </option>
                        @endforeach
                    </select>
                    @if(count($targets) > 2)
                        <button type="button" wire:click="removeTarget({{ $index }})" class="btn-secondary px-2 py-2 text-xs">×</button>
                    @endif
                </div>
            @endforeach

            @if(count($targets) < 3)
                <button type="button" wire:click="addTarget" class="btn-secondary text-xs">+ Add 3rd model</button>
            @endif
        </div>

        <div class="grid gap-3 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Prompt</label>
                <textarea wire:model="prompt" rows="3" placeholder="Enter one prompt to compare across the selected models…" class="input-field mt-1"></textarea>
                @error('prompt')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">System prompt (optional)</label>
                    <input type="text" wire:model="systemPrompt" class="input-field mt-1 text-xs">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Max tokens</label>
                        <input type="number" wire:model="maxTokens" min="1" max="16384" class="input-field mt-1 font-mono text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Temp</label>
                        <input type="number" step="0.1" min="0" max="2" wire:model="temperature" class="input-field mt-1 font-mono text-xs">
                    </div>
                </div>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" x-show="!running" @click="runComparison()" class="btn-primary">Run comparison</button>
            <button type="button" x-show="running" @click="stopAll()" class="btn-danger">Stop all streams</button>
        </div>
    </section>

    {{-- Live streaming columns --}}
    <div x-show="running" x-cloak class="grid gap-4" :class="columns.length === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2'">
        <template x-for="col in columns" :key="col.index">
            <div class="card flex flex-col p-4">
                <div class="mb-2 flex items-center justify-between border-b border-zinc-200 pb-2 text-xs dark:border-zinc-800">
                    <span class="font-mono font-semibold" x-text="$wire.blindMode ? ('Model ' + String.fromCharCode(65 + col.index)) : (col.provider + ' / ' + col.model)"></span>
                    <span x-show="!col.done" class="animate-pulse text-indigo-600">Streaming…</span>
                    <span x-show="col.done" class="text-emerald-600">Done</span>
                </div>
                <pre class="flex-1 whitespace-pre-wrap font-sans text-sm text-zinc-900 dark:text-zinc-100" x-text="col.text"></pre>
                <p x-show="col.error" class="mt-2 rounded bg-red-50 p-2 text-xs text-red-700 dark:bg-red-950/60 dark:text-red-300" x-text="col.error"></p>
            </div>
        </template>
    </div>

    {{-- Completed Comparison Results + Fastest/Cheapest + Voting --}}
    @if($activeComparison && $activeComparison->runs->isNotEmpty())
        @php
            $hideNames = $activeComparison->blind_mode && $activeComparison->winner_run_id === null;
        @endphp
        <div class="grid gap-4 {{ $activeComparison->runs->count() === 3 ? 'lg:grid-cols-3' : 'lg:grid-cols-2' }}">
            @foreach($activeComparison->runs as $idx => $run)
                <article wire:key="cmp-run-{{ $run->id }}" @class([
                    'card flex flex-col p-5',
                    'ring-2 ring-indigo-600' => $activeComparison->winner_run_id === $run->id,
                ])>
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                        <div class="flex items-center gap-2">
                            @if($hideNames)
                                <span class="rounded bg-zinc-200 px-2 py-0.5 font-mono text-xs font-semibold text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200">
                                    Model {{ chr(65 + $idx) }}
                                </span>
                            @else
                                <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                                <code class="font-mono text-xs">{{ $run->model }}</code>
                            @endif
                        </div>

                        <div class="flex flex-wrap gap-1">
                            @if($fastestRunId === $run->id)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">Fastest</span>
                            @endif
                            @if($cheapestRunId === $run->id)
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-semibold text-blue-800 dark:bg-blue-950 dark:text-blue-300">Cheapest</span>
                            @endif
                            @if($activeComparison->winner_run_id === $run->id)
                                <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-[11px] font-semibold text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300">Winner</span>
                            @endif
                        </div>
                    </div>

                    <div class="my-4 flex-1 whitespace-pre-wrap text-sm text-zinc-800 dark:text-zinc-200">
                        @if($run->response)
                            {{ $run->response }}
                        @elseif($run->error_message)
                            <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300">
                                <span class="font-mono font-semibold">[{{ $run->error_code }}]</span> {{ $run->error_message }}
                            </div>
                        @endif
                    </div>

                    <div class="mt-auto space-y-3 border-t border-zinc-200 pt-3 dark:border-zinc-800">
                        <div class="flex flex-wrap gap-x-3 gap-y-1 font-mono text-[11px] text-zinc-500">
                            <span>{{ $run->input_tokens ?? 'n/a' }}/{{ $run->output_tokens ?? 'n/a' }} tok</span>
                            <span>{{ $run->formattedCost() }}</span>
                            <span>{{ $run->latency_ms ?? 'n/a' }} ms</span>
                        </div>
                        <button
                            type="button"
                            wire:click="voteWinner({{ $run->id }})"
                            class="w-full {{ $activeComparison->winner_run_id === $run->id ? 'btn-primary' : 'btn-secondary' }} text-xs"
                        >
                            {{ $activeComparison->winner_run_id === $run->id ? 'Selected as best answer' : 'Vote best answer' }}
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
