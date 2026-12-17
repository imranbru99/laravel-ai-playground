<div class="space-y-6">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Run History</h1>
            <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Search and filter past prompts, inspect costs, export Laravel code, or create revocable share links.</p>
        </div>
        <button type="button" wire:click="resetFilters" class="btn-secondary text-xs">Reset filters</button>
    </div>

    <section class="card grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
        <input type="search" wire:model.live.debounce.250ms="search" placeholder="Search prompts or responses…" class="input-field sm:col-span-2">
        <select wire:model.live="provider" class="input-field">
            <option value="">All providers</option>
            @foreach($providers as $prov)
                <option value="{{ $prov->value }}">{{ $prov->label() }}</option>
            @endforeach
        </select>
        <select wire:model.live="status" class="input-field">
            <option value="">All statuses</option>
            @foreach($statuses as $st)
                <option value="{{ $st->value }}">{{ $st->label() }}</option>
            @endforeach
        </select>
        <input type="text" wire:model.live.debounce.250ms="model" placeholder="Filter by model ID…" class="input-field font-mono text-xs">
        <input type="date" wire:model.live="dateFrom" aria-label="Date from" class="input-field text-xs">
        <input type="date" wire:model.live="dateTo" aria-label="Date to" class="input-field text-xs">
        <div class="grid grid-cols-2 gap-2">
            <input type="number" step="0.0001" wire:model.live.debounce.300ms="minCost" placeholder="Min $" class="input-field font-mono text-xs">
            <input type="number" step="0.0001" wire:model.live.debounce.300ms="maxCost" placeholder="Max $" class="input-field font-mono text-xs">
        </div>
    </section>

    <div class="card overflow-x-auto">
        <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
            <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:bg-zinc-900/70">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Provider / Model</th>
                    <th class="px-4 py-3">Prompt</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Tokens</th>
                    <th class="px-4 py-3 text-right">Cost</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                @forelse($runs as $run)
                    <tr wire:key="hist-{{ $run->id }}" class="hover:bg-zinc-50 dark:hover:bg-zinc-900/40">
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs text-zinc-500">{{ $run->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="whitespace-nowrap px-4 py-3">
                            <span class="{{ $run->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $run->provider }}</span>
                            <code class="ml-1 font-mono text-xs text-zinc-700 dark:text-zinc-300">{{ $run->model }}</code>
                        </td>
                        <td class="max-w-xs truncate px-4 py-3 text-zinc-800 dark:text-zinc-200">{{ $run->prompt }}</td>
                        <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ $run->status->value }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-xs text-zinc-600 dark:text-zinc-400">
                            {{ $run->input_tokens ?? 'n/a' }} / {{ $run->output_tokens ?? 'n/a' }}
                        </td>
                        <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-xs">{{ $run->formattedCost() }}</td>
                        <td class="whitespace-nowrap px-4 py-3 text-right text-xs">
                            <a href="{{ route('history.show', $run) }}" class="font-medium text-indigo-600 hover:underline dark:text-indigo-400">Inspect &amp; Share</a>
                            <span class="mx-1 text-zinc-300">·</span>
                            <a href="{{ route('runs.export-code', $run) }}" class="font-medium text-zinc-600 hover:text-indigo-600 dark:text-zinc-300 dark:hover:text-indigo-400">Code</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-10 text-center text-sm text-zinc-500">No runs found for your current filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>
        {{ $runs->links() }}
    </div>
</div>
