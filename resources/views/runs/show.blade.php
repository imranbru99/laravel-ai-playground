<x-layouts.app title="Run Details & Sharing">
    <div class="mx-auto max-w-4xl space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                    <code class="font-mono text-sm text-zinc-700 dark:text-zinc-300">{{ $run->model }}</code>
                    <span class="rounded bg-zinc-100 px-2 py-0.5 font-mono text-xs dark:bg-zinc-800">{{ $run->status->value }}</span>
                </div>
                <p class="mt-1 font-mono text-xs text-zinc-500">ULID: {{ $run->ulid }} · {{ $run->created_at?->format('Y-m-d H:i:s') }} UTC</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('runs.export-code', $run) }}" class="btn-primary text-xs">Export Laravel Code</a>
                <a href="{{ route('templates.index', ['from_run' => $run->id]) }}" class="btn-secondary text-xs">Save as Template</a>
                <a href="{{ route('history.index') }}" class="btn-secondary text-xs">Back to History</a>
            </div>
        </div>

        <section class="card space-y-4 p-6">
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
                @else
                    <p class="mt-2 text-sm text-zinc-500">No response recorded.</p>
                @endif
            </div>

            <div class="flex flex-wrap gap-4 border-t border-zinc-200 pt-3 font-mono text-xs text-zinc-500 dark:border-zinc-800">
                <span>in: {{ $run->input_tokens ?? 'n/a' }} tok</span>
                <span>out: {{ $run->output_tokens ?? 'n/a' }} tok</span>
                <span>cost: {{ $run->formattedCost() }}</span>
                <span>TTFT: {{ $run->first_token_ms !== null ? $run->first_token_ms.' ms' : 'n/a' }}</span>
                <span>total: {{ $run->latency_ms !== null ? $run->latency_ms.' ms' : 'n/a' }}</span>
            </div>
        </section>

        {{-- Share Link Management --}}
        <section class="card space-y-4 p-6">
            <h2 class="text-lg font-semibold text-zinc-900 dark:text-white">Share Result (Read-Only Link)</h2>
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                <strong>Privacy warning:</strong> Publishing creates an unguessable read-only link that anyone with the URL can view. Pages are marked <code class="font-mono">noindex</code> and uploaded attachments are never included. Do not share confidential prompts or personal data.
            </div>

            <form method="POST" action="{{ route('history.share.store', $run) }}" class="space-y-3">
                @csrf
                <div class="flex flex-wrap items-center gap-4">
                    <div>
                        <label for="expires_in_days" class="block text-xs font-medium text-zinc-700 dark:text-zinc-300">Expires after</label>
                        <select id="expires_in_days" name="expires_in_days" class="input-field mt-1 text-xs">
                            <option value="1">24 hours</option>
                            <option value="7" selected>7 days</option>
                            <option value="30">30 days</option>
                        </select>
                    </div>
                    <label class="mt-4 flex items-center gap-2 text-xs text-zinc-700 dark:text-zinc-300">
                        <input type="checkbox" name="confirmed_warning" value="1" required class="rounded border-zinc-300 text-indigo-600">
                        <span>I understand this prompt and response will be readable via the share link.</span>
                    </label>
                </div>
                @error('confirmed_warning')
                    <p class="text-xs text-red-600">{{ $message }}</p>
                @enderror
                <button type="submit" class="btn-primary text-xs">Create share link</button>
            </form>

            @if($shareLinks->isNotEmpty())
                <div class="space-y-2 border-t border-zinc-200 pt-4 dark:border-zinc-800">
                    @foreach($shareLinks as $link)
                        <div class="flex flex-col justify-between gap-2 rounded-lg border border-zinc-200 p-3 text-xs sm:flex-row sm:items-center dark:border-zinc-800">
                            <div class="min-w-0 flex-1">
                                <a href="{{ $link->publicUrl() }}" target="_blank" class="block truncate font-mono text-indigo-600 hover:underline dark:text-indigo-400">{{ $link->publicUrl() }}</a>
                                <p class="mt-1 text-zinc-500">
                                    Views: {{ $link->views }} ·
                                    @if($link->revoked_at)
                                        <span class="text-red-600">Revoked {{ $link->revoked_at->diffForHumans() }}</span>
                                    @elseif($link->expires_at)
                                        Expires {{ $link->expires_at->format('Y-m-d H:i') }} UTC
                                    @else
                                        No expiry
                                    @endif
                                </p>
                            </div>
                            @if($link->revoked_at === null)
                                <form method="POST" action="{{ route('share.revoke', $link) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-danger py-1 text-xs">Revoke</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-layouts.app>
