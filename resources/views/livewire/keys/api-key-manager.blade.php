<div class="mx-auto max-w-4xl space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Bring Your Own API Keys</h1>
        <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">
            Keys are encrypted at rest, never displayed again after saving, never logged, and only sent to the official provider endpoint.
        </p>
    </div>

    @if($canUsePlatformKeys)
        <div class="rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-800 dark:border-indigo-900 dark:bg-indigo-950/60 dark:text-indigo-200">
            Your account can fall back to configured platform keys when you have not stored a personal key for a provider.
        </div>
    @endif

    <div class="space-y-4">
        @foreach($providers as $provider)
            @php
                $stored = $storedKeys->get($provider->id);
                $providerEnum = $provider->providerEnum();
                $status = $feedback[$provider->id] ?? null;
            @endphp

            <section wire:key="provider-{{ $provider->id }}" class="card p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="{{ $providerEnum?->badgeClass() ?? 'badge-openai' }}">{{ $provider->name }}</span>
                            @if($stored)
                                <span class="font-mono text-xs text-zinc-600 dark:text-zinc-400">{{ $stored->maskedKey() }}</span>
                                @if($stored->verified_at)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">Verified</span>
                                @else
                                    <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800 dark:bg-amber-950 dark:text-amber-300">Unverified</span>
                                @endif
                            @else
                                <span class="text-xs text-zinc-500">Not configured</span>
                            @endif
                        </div>

                        <p class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">
                            Official endpoint: <code class="font-mono">{{ $providerEnum?->apiBaseUrl() }}</code>
                            @if($providerEnum)
                                · <a href="{{ $providerEnum->keyDocsUrl() }}" target="_blank" rel="noopener noreferrer" class="text-indigo-600 hover:underline dark:text-indigo-400">Get an API key</a>
                            @endif
                        </p>

                        @if($stored?->last_used_at)
                            <p class="mt-1 text-xs text-zinc-500">Last used {{ $stored->last_used_at->diffForHumans() }}</p>
                        @endif
                    </div>

                    @if($stored)
                        <div class="flex flex-wrap gap-2">
                            <button
                                type="button"
                                wire:click="verifyKey({{ $provider->id }})"
                                wire:loading.attr="disabled"
                                wire:target="verifyKey({{ $provider->id }})"
                                class="btn-secondary text-xs"
                            >
                                <span wire:loading.remove wire:target="verifyKey({{ $provider->id }})">Verify key</span>
                                <span wire:loading wire:target="verifyKey({{ $provider->id }})">Verifying…</span>
                            </button>

                            <button
                                type="button"
                                wire:click="deleteKey({{ $provider->id }})"
                                wire:confirm="Remove your stored {{ $provider->name }} API key?"
                                class="btn-danger text-xs"
                            >
                                Remove
                            </button>
                        </div>
                    @endif
                </div>

                <form wire:submit="saveKey({{ $provider->id }})" class="mt-4 flex flex-col gap-3 sm:flex-row">
                    <input
                        type="password"
                        autocomplete="off"
                        spellcheck="false"
                        wire:model="inputs.{{ $provider->id }}"
                        placeholder="{{ $stored ? 'Paste a new key to replace ••••'.$stored->last_four : 'Paste your '.$provider->name.' API key' }}"
                        class="input-field flex-1 font-mono"
                    >
                    <button type="submit" class="btn-primary whitespace-nowrap">
                        {{ $stored ? 'Replace key' : 'Save key' }}
                    </button>
                </form>

                @if($status)
                    <p class="mt-3 text-xs font-medium {{ $status['ok'] ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600 dark:text-red-400' }}">
                        {{ $status['message'] }}
                    </p>
                @endif
            </section>
        @endforeach
    </div>
</div>
