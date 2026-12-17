<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Advanced Labs</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Test structured JSON schemas, safe tool calling, and private vision/PDF inputs through the Laravel AI SDK.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <select wire:model.live="provider" class="input-field w-auto text-xs">
                @foreach($providers as $prov)
                    <option value="{{ $prov->slug }}">{{ $prov->name }}</option>
                @endforeach
            </select>
            <select wire:model.live="model" class="input-field w-auto font-mono text-xs">
                @foreach($models as $m)
                    <option value="{{ $m->model_id }}">{{ $m->label }}</option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Tabs --}}
    <div class="flex flex-wrap gap-2 border-b border-zinc-200 pb-2 dark:border-zinc-800">
        @foreach(['structured' => '1. Structured Output', 'tools' => '2. Tool Calling', 'vision' => '3. Vision & Documents'] as $tabKey => $tabLabel)
            <button
                type="button"
                wire:click="$set('activeTab', '{{ $tabKey }}')"
                @class([
                    'rounded-lg px-4 py-2 text-sm font-medium transition',
                    'bg-indigo-600 text-white' => $activeTab === $tabKey,
                    'text-zinc-600 hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900' => $activeTab !== $tabKey,
                ])
            >
                {{ $tabLabel }}
            </button>
        @endforeach
    </div>

    {{-- Tab 1: Structured Output --}}
    @if($activeTab === 'structured')
        <section class="card space-y-5 p-6">
            @if(! $supportsStructured)
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    The selected model ({{ $selectedModel?->label ?? $model }}) does not support structured JSON output. Switch to a model with the <code class="font-mono">structured_output</code> capability.
                </div>
            @else
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Visual JSON Schema Builder</h2>
                        <button type="button" wire:click="addSchemaField" class="btn-secondary py-1 text-xs">+ Add field</button>
                    </div>

                    <div class="space-y-2">
                        @foreach($schemaFields as $idx => $field)
                            <div wire:key="sf-{{ $idx }}" class="grid gap-2 sm:grid-cols-12">
                                <input type="text" wire:model="schemaFields.{{ $idx }}.name" placeholder="field_name" class="input-field font-mono text-xs sm:col-span-3">
                                <select wire:model="schemaFields.{{ $idx }}.type" class="input-field text-xs sm:col-span-2">
                                    <option value="string">string</option>
                                    <option value="integer">integer</option>
                                    <option value="number">number</option>
                                    <option value="boolean">boolean</option>
                                    <option value="array">array&lt;string&gt;</option>
                                </select>
                                <input type="text" wire:model="schemaFields.{{ $idx }}.description" placeholder="Description" class="input-field text-xs sm:col-span-5">
                                <label class="flex items-center gap-1 text-xs sm:col-span-1">
                                    <input type="checkbox" wire:model="schemaFields.{{ $idx }}.required" class="rounded border-zinc-300 text-indigo-600">
                                    <span>Req</span>
                                </label>
                                <button type="button" wire:click="removeSchemaField({{ $idx }})" class="btn-secondary px-2 py-1 text-xs sm:col-span-1">×</button>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Input text / prompt</label>
                    <textarea wire:model="prompt" rows="4" placeholder="Paste customer feedback, an invoice, or text to extract structured JSON from…" class="input-field mt-1"></textarea>
                </div>

                <button type="button" wire:click="runStructured" wire:loading.attr="disabled" class="btn-primary">
                    <span wire:loading.remove wire:target="runStructured">Run Structured Extraction</span>
                    <span wire:loading wire:target="runStructured">Running…</span>
                </button>
            @endif
        </section>
    @endif

    {{-- Tab 2: Tool Calling --}}
    @if($activeTab === 'tools')
        <section class="card space-y-5 p-6">
            @if(! $supportsTools)
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    The selected model ({{ $selectedModel?->label ?? $model }}) does not support tool calling. Choose a model with the <code class="font-mono">tools</code> capability.
                </div>
            @else
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="space-y-2">
                        <p class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Safe sandboxed demo tools</p>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" value="calculator" wire:model="enabledTools" class="rounded border-zinc-300 text-indigo-600">
                            <span><strong>Calculator</strong> — pure arithmetic</span>
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" value="current_time" wire:model="enabledTools" class="rounded border-zinc-300 text-indigo-600">
                            <span><strong>Current Time</strong> — IANA timezone clock</span>
                        </label>
                        <label class="flex items-center gap-2 text-sm">
                            <input type="checkbox" value="product_search" wire:model="enabledTools" class="rounded border-zinc-300 text-indigo-600">
                            <span><strong>Product Search</strong> — in-memory demo catalog</span>
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Max tool steps (hard cap: 5)</label>
                        <input type="number" min="1" max="5" wire:model="maxSteps" class="input-field mt-1 w-32 font-mono text-xs">
                        <p class="mt-2 text-xs text-zinc-500">No tool in this lab can execute shell commands, raw SQL, or fetch arbitrary URLs.</p>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Prompt</label>
                    <textarea wire:model="prompt" rows="3" placeholder="e.g. Find keyboards under $200, calculate total for 3 units, and tell me the current time in Asia/Dhaka." class="input-field mt-1"></textarea>
                </div>

                <button type="button" wire:click="runTools" wire:loading.attr="disabled" class="btn-primary">
                    <span wire:loading.remove wire:target="runTools">Run with Tools</span>
                    <span wire:loading wire:target="runTools">Calling tools…</span>
                </button>
            @endif
        </section>
    @endif

    {{-- Tab 3: Vision & Documents --}}
    @if($activeTab === 'vision')
        <section class="card space-y-5 p-6">
            @if(! $supportsVision && ! $supportsDocuments)
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    The selected model does not support image vision or PDF document inputs.
                </div>
            @else
                <p class="text-xs text-zinc-600 dark:text-zinc-400">
                    Allowed formats:
                    @if($supportsVision) <span class="font-mono">JPG, PNG, WEBP</span> @endif
                    @if($supportsDocuments) <span class="font-mono">PDF</span> @endif
                    (max 10 MB). Stored on private disk and automatically deleted after 24 hours.
                </p>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Upload image or PDF</label>
                    <input type="file" wire:model="uploadedFile" accept=".jpg,.jpeg,.png,.webp,.pdf" class="input-field mt-1 text-xs">
                    @error('uploadedFile') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Prompt</label>
                    <textarea wire:model="prompt" rows="3" placeholder="Describe what is in this image or summarize this PDF…" class="input-field mt-1"></textarea>
                </div>

                <button type="button" wire:click="runVisionOrDocument" wire:loading.attr="disabled" class="btn-primary">
                    <span wire:loading.remove wire:target="runVisionOrDocument">Analyze Attachment</span>
                    <span wire:loading wire:target="runVisionOrDocument">Uploading &amp; running…</span>
                </button>
            @endif
        </section>
    @endif

    {{-- Output Panel --}}
    @if($errorMessage || $resultText !== null || $structuredResult !== null || $toolTrace !== [] || $schemaErrors !== [])
        <section class="card space-y-4 p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-zinc-200 pb-3 dark:border-zinc-800">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Lab Result</h2>
                <div class="flex items-center gap-3 font-mono text-xs text-zinc-500">
                    @if($costLabel) <span>cost: {{ $costLabel }}</span> @endif
                    @if($latencyMs !== null) <span>{{ $latencyMs }} ms</span> @endif
                    @if($lastRunId && Route::has('runs.export-code'))
                        <a href="{{ route('runs.export-code', $lastRunId) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">Export Laravel Code</a>
                    @endif
                </div>
            </div>

            @if($errorMessage)
                <div class="rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-700 dark:border-red-900 dark:bg-red-950/60 dark:text-red-300">
                    {{ $errorMessage }}
                </div>
            @endif

            @if($schemaErrors !== [])
                <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    <p class="font-semibold">Schema validation warnings:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach($schemaErrors as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($structuredResult !== null)
                <pre class="overflow-x-auto rounded-lg bg-zinc-900 p-4 font-mono text-xs text-emerald-300">{{ json_encode($structuredResult, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</pre>
            @endif

            @if($toolTrace !== [])
                <div class="space-y-2">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-zinc-500">Tool Call Trace</h3>
                    @foreach($toolTrace as $step)
                        <div class="rounded-lg border border-zinc-200 bg-zinc-50 p-3 font-mono text-xs dark:border-zinc-800 dark:bg-zinc-950">
                            <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ strtoupper((string) ($step['type'] ?? 'step')) }}: {{ $step['name'] ?? '' }}</span>
                            <pre class="mt-1 overflow-x-auto text-[11px] text-zinc-700 dark:text-zinc-300">{{ json_encode($step['arguments'] ?? $step['result'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                        </div>
                    @endforeach
                </div>
            @endif

            @if($resultText !== null && $structuredResult === null)
                <div class="whitespace-pre-wrap text-sm text-zinc-800 dark:text-zinc-200">{{ $resultText }}</div>
            @endif
        </section>
    @endif
</div>
