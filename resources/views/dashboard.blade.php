<x-layouts.app title="Dashboard">
    <div class="space-y-6">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-zinc-900 dark:text-white">Welcome back, {{ $user->name }}</h1>
                <p class="mt-1 text-sm text-zinc-600 dark:text-zinc-400">Your runs, token usage, and estimated cost across OpenAI, Anthropic Claude, and Google Gemini.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('playground') }}" class="btn-primary">Open Playground</a>
                <a href="{{ route('compare') }}" class="btn-secondary">Compare Models</a>
                <a href="{{ route('keys.index') }}" class="btn-secondary">API Keys</a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Total Runs</p>
                <p class="mt-2 font-mono text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($stats['total_runs']) }}</p>
                <p class="mt-1 font-mono text-xs text-zinc-500">{{ $stats['runs_today'] }} / {{ $stats['daily_limit'] }} today</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Input Tokens</p>
                <p class="mt-2 font-mono text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($stats['total_input_tokens']) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Output Tokens</p>
                <p class="mt-2 font-mono text-2xl font-bold text-zinc-900 dark:text-white">{{ number_format($stats['total_output_tokens']) }}</p>
            </div>
            <div class="card p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-zinc-500">Estimated Total Cost</p>
                <p class="mt-2 font-mono text-2xl font-bold text-indigo-600 dark:text-indigo-400">${{ $stats['total_cost_usd'] }}</p>
            </div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card p-5">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Usage by Provider</h2>
                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-zinc-200 text-left text-xs text-zinc-500 dark:border-zinc-800">
                            <tr>
                                <th class="pb-2">Provider</th>
                                <th class="pb-2 text-right">Runs</th>
                                <th class="pb-2 text-right">Tokens</th>
                                <th class="pb-2 text-right">Avg Latency</th>
                                <th class="pb-2 text-right">Est. Cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 font-mono text-xs dark:divide-zinc-800">
                            @forelse($stats['by_provider'] as $row)
                                <tr>
                                    <td class="py-2.5 font-semibold">{{ $row['provider'] }}</td>
                                    <td class="py-2.5 text-right">{{ number_format($row['runs']) }}</td>
                                    <td class="py-2.5 text-right">{{ number_format($row['tokens']) }}</td>
                                    <td class="py-2.5 text-right">{{ $row['avg_latency_ms'] }} ms</td>
                                    <td class="py-2.5 text-right">${{ $row['cost_usd'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center font-sans text-zinc-500">No runs recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="card p-5">
                <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Daily Activity (Last 14 Days)</h2>
                <div class="mt-4 max-h-72 overflow-y-auto">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-zinc-200 text-left text-xs text-zinc-500 dark:border-zinc-800">
                            <tr>
                                <th class="pb-2">Date</th>
                                <th class="pb-2 text-right">Runs</th>
                                <th class="pb-2 text-right">Tokens</th>
                                <th class="pb-2 text-right">Est. Cost</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 font-mono text-xs dark:divide-zinc-800">
                            @foreach(array_reverse($stats['by_day']) as $day)
                                <tr>
                                    <td class="py-2">{{ $day['date'] }}</td>
                                    <td class="py-2 text-right">{{ number_format($day['runs']) }}</td>
                                    <td class="py-2 text-right">{{ number_format($day['tokens']) }}</td>
                                    <td class="py-2 text-right">${{ $day['cost_usd'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
