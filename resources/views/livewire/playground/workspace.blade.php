<div
    class="grid min-h-[calc(100vh-3.5rem)] grid-cols-1 lg:grid-cols-12"
    x-data="{
        streaming: false,
        streamText: '',
        streamPrompt: '',
        streamError: '',
        streamMeta: null,
        abortController: null,
        async sendPrompt(overridePrompt = null) {
            if (this.streaming) return;
            const promptText = (overridePrompt !== null ? overridePrompt : $wire.prompt || '').trim();
            if (!promptText) return;

            this.streaming = true;
            this.streamText = '';
            this.streamPrompt = promptText;
            this.streamError = '';
            this.streamMeta = null;
            this.abortController = new AbortController();

            const payload = {
                provider: $wire.provider,
                model: $wire.model,
                prompt: promptText,
                conversation_id: $wire.conversationId,
                mode: 'chat',
                system_prompt: $wire.systemPrompt || null,
                temperature: $wire.temperature !== '' && $wire.temperature !== null ? Number($wire.temperature) : null,
                top_p: $wire.topP !== '' && $wire.topP !== null ? Number($wire.topP) : null,
                max_tokens: $wire.maxTokens ? Number($wire.maxTokens) : null,
            };

            let resolvedConversationId = $wire.conversationId;

            try {
                const response = await fetch('{{ route('playground.stream') }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'text/event-stream',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                    },
                    body: JSON.stringify(payload),
                    signal: this.abortController.signal,
                });

                if (!response.ok || !response.body) {
                    const text = await response.text();
                    this.streamError = text || 'Request failed with status ' + response.status;
                    return;
                }

                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    buffer += decoder.decode(value, { stream: true });
                    const parts = buffer.split('\n\n');
                    buffer = parts.pop() || '';

                    for (const chunk of parts) {
                        let eventName = 'message';
                        let dataStr = '';
                        for (const line of chunk.split('\n')) {
                            if (line.startsWith('event:')) eventName = line.slice(6).trim();
                            if (line.startsWith('data:')) dataStr += line.slice(5).trim();
                        }
                        if (!dataStr) continue;
                        const data = JSON.parse(dataStr);

                        if (eventName === 'conversation' && data.id) {
                            resolvedConversationId = data.id;
                        } else if (eventName === 'delta' && data.delta) {
                            this.streamText += data.delta;
                        } else if (eventName === 'error') {
                            this.streamError = data.message || 'Provider error occurred.';
                        } else if (eventName === 'done') {
                            this.streamMeta = data;
                        }
                    }
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.streamError = err.message || 'Network error during streaming.';
                }
            } finally {
                this.streaming = false;
                this.abortController = null;
                $wire.prompt = '';
                await $wire.onStreamFinished(resolvedConversationId);
            }
        },
        stopStream() {
            if (this.abortController) {
                this.abortController.abort();
            }
        }
    }"
    @keydown.window.escape="stopStream()"
>
    {{-- Left Panel: Conversations --}}
    <aside class="flex flex-col border-b border-zinc-200 bg-white lg:col-span-3 lg:border-r lg:border-b-0 xl:col-span-2 dark:border-zinc-800 dark:bg-zinc-950">
        <div class="flex items-center justify-between gap-2 border-b border-zinc-200 p-3 dark:border-zinc-800">
            <button type="button" wire:click="newConversation" class="btn-primary w-full text-xs">
                + New conversation
            </button>
        </div>

        <div class="p-3">
            <input type="search" wire:model.live.debounce.250ms="search" placeholder="Search conversations…" class="input-field text-xs">
        </div>

        <div class="flex-1 space-y-1 overflow-y-auto px-2 pb-4">
            @forelse($conversations as $conv)
                <div
                    wire:key="conv-{{ $conv->id }}"
                    @class([
                        'group rounded-lg p-2 text-xs transition',
                        'bg-indigo-50 text-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-200' => $conversationId === $conv->id,
                        'text-zinc-700 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900' => $conversationId !== $conv->id,
                    ])
                >
                    @if($editingTitleId === $conv->id)
                        <form wire:submit="saveRename" class="flex gap-1">
                            <input type="text" wire:model="editingTitleValue" class="input-field py-1 text-xs" autofocus>
                            <button type="submit" class="btn-primary px-2 py-1 text-xs">Save</button>
                        </form>
                    @else
                        <div class="flex items-start justify-between gap-2">
                            <button type="button" wire:click="selectConversation({{ $conv->id }})" class="flex-1 truncate text-left font-medium">
                                @if($conv->pinned)
                                    <span title="Pinned" class="mr-1 text-amber-500">★</span>
                                @endif
                                {{ $conv->title }}
                            </button>
                            <div class="flex shrink-0 items-center gap-1 opacity-80 group-hover:opacity-100">
                                <button type="button" wire:click="togglePin({{ $conv->id }})" title="{{ $conv->pinned ? 'Unpin' : 'Pin' }}" class="rounded px-1 hover:bg-zinc-200 dark:hover:bg-zinc-800">★</button>
                                <button type="button" wire:click="startRename({{ $conv->id }})" title="Rename" class="rounded px-1 hover:bg-zinc-200 dark:hover:bg-zinc-800">✎</button>
                                <button type="button" wire:click="deleteConversation({{ $conv->id }})" wire:confirm="Delete this conversation and its runs?" title="Delete" class="rounded px-1 text-red-600 hover:bg-red-100 dark:text-red-400 dark:hover:bg-red-950">×</button>
                            </div>
                        </div>
                    @endif
                </div>
            @empty
                <p class="px-2 py-6 text-center text-xs text-zinc-500">No conversations yet. Send your first prompt.</p>
            @endforelse
        </div>

        @if($activeConversation)
            <div class="flex items-center justify-between gap-2 border-t border-zinc-200 p-3 text-xs dark:border-zinc-800">
                <a href="{{ route('conversations.export.markdown', $activeConversation) }}" class="btn-secondary flex-1 py-1.5 text-center text-xs">Export MD</a>
                <a href="{{ route('conversations.export.json', $activeConversation) }}" class="btn-secondary flex-1 py-1.5 text-center text-xs">Export JSON</a>
            </div>
        @endif
    </aside>

    {{-- Centre Panel: Messages & Composer --}}
    <section class="flex flex-col bg-zinc-50 lg:col-span-6 xl:col-span-7 dark:bg-zinc-950">
        <div class="flex-1 space-y-6 overflow-y-auto p-4 sm:p-6">
            @if($activeConversation && $activeConversation->runs->isNotEmpty())
                @foreach($activeConversation->runs as $run)
                    <div wire:key="run-{{ $run->id }}" class="space-y-3">
                        {{-- User prompt --}}
                        <div class="ml-auto max-w-3xl rounded-xl bg-indigo-600 px-4 py-3 text-sm text-white shadow-xs">
                            <div class="flex items-start justify-between gap-3">
                                <p class="whitespace-pre-wrap">{{ $run->prompt }}</p>
                                <button
                                    type="button"
                                    wire:click="prepareEditAndResend({{ $run->id }})"
                                    title="Edit and resend"
                                    class="shrink-0 rounded bg-indigo-500/70 px-2 py-0.5 text-[11px] font-medium text-white hover:bg-indigo-400"
                                >
                                    Edit
                                </button>
                            </div>
                        </div>

                        {{-- Assistant answer --}}
                        <div class="card max-w-4xl p-4 sm:p-5">
                            <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                                    <code class="font-mono text-xs text-zinc-700 dark:text-zinc-300">{{ $run->model }}</code>
                                    @if($run->status->value !== 'completed')
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[11px] text-amber-800 dark:bg-amber-950 dark:text-amber-300">{{ $run->status->value }}</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <button type="button" @click="sendPrompt(@js($run->prompt))" class="text-zinc-500 hover:text-indigo-600 dark:text-zinc-400 dark:hover:text-indigo-400">Regenerate</button>
                                    <button type="button" wire:click="inspectRun({{ $run->id }})" class="text-zinc-500 hover:text-indigo-600 dark:text-zinc-400 dark:hover:text-indigo-400">Inspector</button>
                                    @if(Route::has('runs.export-code'))
                                        <a href="{{ route('runs.export-code', $run) }}" class="text-zinc-500 hover:text-indigo-600 dark:text-zinc-400 dark:hover:text-indigo-400">Laravel Code</a>
                                    @endif
                                    @if(Route::has('history.show'))
                                        <a href="{{ route('history.show', $run) }}" class="text-zinc-500 hover:text-indigo-600 dark:text-zinc-400 dark:hover:text-indigo-400">Share / Details</a>
                                    @endif
                                </div>
                            </div>

                            @if($run->response)
                                <div class="prose prose-sm prose-zinc dark:prose-invert max-w-none break-words">
                                    {!! $markdown->render($run->response) !!}
                                </div>
                            @endif

                            @if($run->error_message)
                                <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300">
                                    <span class="font-mono font-semibold">[{{ $run->error_code ?? 'error' }}]</span> {{ $run->error_message }}
                                </div>
                            @endif

                            <div class="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 border-t border-zinc-200 pt-2.5 font-mono text-[11px] text-zinc-500 dark:border-zinc-800 dark:text-zinc-400">
                                <span>in: {{ $run->input_tokens ?? 'n/a' }} tok</span>
                                <span>out: {{ $run->output_tokens ?? 'n/a' }} tok</span>
                                <span>cost: {{ $run->formattedCost() }}</span>
                                <span>TTFT: {{ $run->first_token_ms !== null ? $run->first_token_ms.' ms' : 'n/a' }}</span>
                                <span>total: {{ $run->latency_ms !== null ? $run->latency_ms.' ms' : 'n/a' }}</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <div class="mx-auto max-w-xl py-16 text-center" x-show="!streaming && !streamText">
                    <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Laravel AI Playground</h2>
                    <p class="mt-2 text-sm text-zinc-600 dark:text-zinc-400">
                        Pick a provider and model on the right, type a prompt below, and press <kbd class="rounded border border-zinc-300 px-1.5 py-0.5 font-mono text-xs dark:border-zinc-700">Ctrl/Cmd+Enter</kbd> to stream.
                    </p>
                </div>
            @endif

            {{-- Live streaming preview --}}
            <div x-show="streaming || streamText || streamError" x-cloak class="space-y-3">
                <div class="ml-auto max-w-3xl rounded-xl bg-indigo-600 px-4 py-3 text-sm text-white shadow-xs">
                    <p class="whitespace-pre-wrap" x-text="streamPrompt"></p>
                </div>
                <div class="card max-w-4xl p-4 sm:p-5">
                    <div class="mb-2 flex items-center justify-between text-xs text-zinc-500">
                        <span class="font-mono" x-text="$wire.provider + ' / ' + $wire.model"></span>
                        <span x-show="streaming" class="animate-pulse font-medium text-indigo-600 dark:text-indigo-400">Streaming…</span>
                    </div>
                    <pre class="whitespace-pre-wrap font-sans text-sm text-zinc-900 dark:text-zinc-100" x-text="streamText"></pre>
                    <p x-show="streamError" class="mt-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300" x-text="streamError"></p>
                </div>
            </div>
        </div>

        {{-- Composer --}}
        <div class="border-t border-zinc-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-950">
            <form @submit.prevent="sendPrompt()" class="mx-auto max-w-4xl space-y-2">
                <textarea
                    wire:model="prompt"
                    rows="3"
                    placeholder="Write a prompt… (Ctrl/Cmd+Enter to send, Esc to stop)"
                    @keydown.meta.enter.prevent="sendPrompt()"
                    @keydown.ctrl.enter.prevent="sendPrompt()"
                    class="input-field resize-y"
                ></textarea>
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs text-zinc-500">
                        Shortcuts: <kbd class="font-mono">Ctrl/Cmd+Enter</kbd> run · <kbd class="font-mono">Esc</kbd> stop
                    </p>
                    <div class="flex items-center gap-2">
                        <button type="button" x-show="streaming" @click="stopStream()" class="btn-danger">Stop</button>
                        <button type="submit" x-show="!streaming" class="btn-primary">Run prompt</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    {{-- Right Panel: Model & Capability-Driven Parameters --}}
    <aside class="border-t border-zinc-200 bg-white p-4 lg:col-span-3 lg:border-t-0 lg:border-l dark:border-zinc-800 dark:bg-zinc-950">
        <div class="space-y-4">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:text-zinc-400">Model &amp; Parameters</h2>

            <div>
                <label for="pg-provider" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Provider</label>
                <select id="pg-provider" wire:model.live="provider" class="input-field mt-1">
                    @foreach($providers as $prov)
                        <option value="{{ $prov->slug }}">{{ $prov->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="pg-model" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Model</label>
                <select id="pg-model" wire:model.live="model" class="input-field mt-1 font-mono text-xs">
                    @foreach($providerModels as $m)
                        <option value="{{ $m->model_id }}">{{ $m->label }} ({{ $m->model_id }})</option>
                    @endforeach
                </select>
                @if($selectedModel)
                    <p class="mt-1 font-mono text-[11px] text-zinc-500">
                        ${{ number_format((float) $selectedModel->input_price_per_mtok, 2) }}/1M in ·
                        ${{ number_format((float) $selectedModel->output_price_per_mtok, 2) }}/1M out ·
                        {{ number_format($selectedModel->context_window) }} ctx
                    </p>
                @endif
            </div>

            @if($supportsSystemPrompt)
                <div>
                    <label for="pg-system" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">System prompt</label>
                    <textarea id="pg-system" wire:model="systemPrompt" rows="4" placeholder="You are a helpful Laravel architect…" class="input-field mt-1 text-xs"></textarea>
                </div>
            @endif

            @if($supportsTemperature)
                <div>
                    <div class="flex items-center justify-between text-xs">
                        <label for="pg-temp" class="font-medium text-zinc-700 dark:text-zinc-300">Temperature</label>
                        <span class="font-mono text-zinc-500">{{ $temperature }}</span>
                    </div>
                    <input id="pg-temp" type="range" min="0" max="2" step="0.1" wire:model.live="temperature" class="mt-1 w-full accent-indigo-600">
                </div>
            @else
                <p class="rounded-lg bg-zinc-100 px-3 py-2 text-xs text-zinc-600 dark:bg-zinc-900 dark:text-zinc-400">
                    Temperature is hidden because this model does not accept a custom temperature parameter.
                </p>
            @endif

            @if($supportsTopP)
                <div>
                    <div class="flex items-center justify-between text-xs">
                        <label for="pg-topp" class="font-medium text-zinc-700 dark:text-zinc-300">Top P</label>
                        <span class="font-mono text-zinc-500">{{ $topP }}</span>
                    </div>
                    <input id="pg-topp" type="range" min="0" max="1" step="0.05" wire:model.live="topP" class="mt-1 w-full accent-indigo-600">
                </div>
            @endif

            <div>
                <label for="pg-max-tokens" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Max output tokens</label>
                <input id="pg-max-tokens" type="number" min="1" max="{{ $selectedModel?->max_output ?? 16384 }}" wire:model="maxTokens" class="input-field mt-1 font-mono text-xs">
            </div>

            @if($selectedModel)
                <div class="border-t border-zinc-200 pt-3 dark:border-zinc-800">
                    <p class="text-[11px] font-medium uppercase tracking-wider text-zinc-500">Capabilities</p>
                    <div class="mt-2 flex flex-wrap gap-1">
                        @foreach($selectedModel->enabledCapabilities() as $cap)
                            <span class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10px] text-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">{{ $cap }}</span>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </aside>

    {{-- Request / Response Inspector Modal --}}
    @if($inspectingRun)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="card max-h-[85vh] w-full max-w-3xl overflow-y-auto p-6">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-semibold text-zinc-900 dark:text-white">Sanitised Request / Response Inspector</h3>
                    <button type="button" wire:click="inspectRun(null)" class="btn-secondary py-1 text-xs">Close</button>
                </div>
                <pre class="mt-4 overflow-x-auto rounded-lg bg-zinc-900 p-4 font-mono text-xs text-zinc-100">{{ json_encode($inspectingRun->inspector_payload ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            </div>
        </div>
    @endif
</div>
