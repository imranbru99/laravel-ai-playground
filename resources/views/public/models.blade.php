<x-layouts.public title="Models & Pricing" description="Live database-backed catalog of OpenAI, Anthropic Claude, and Google Gemini models, capabilities, context windows, and USD pricing per 1M tokens.">
    <div class="mx-auto max-w-7xl space-y-10 px-4 py-16 sm:px-6 lg:px-8">
        <div class="max-w-3xl">
            <h1 class="text-3xl font-bold tracking-tight text-zinc-900 sm:text-4xl dark:text-white">Live Model Registry &amp; Pricing</h1>
            <p class="mt-3 text-sm text-zinc-600 dark:text-zinc-400">
                Loaded live from the application database. Prices are shown in USD per 1 million tokens and reflect estimates as of each model's last checked date.
            </p>
        </div>

        @foreach($providers as $provider)
            <section class="space-y-3">
                <div class="flex items-center gap-2">
                    <span class="{{ $provider->providerEnum()?->badgeClass() ?? 'badge-openai' }}">{{ $provider->name }}</span>
                </div>
                <div class="card overflow-x-auto">
                    <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-800">
                        <thead class="bg-zinc-50 text-left text-xs font-semibold uppercase tracking-wider text-zinc-500 dark:bg-zinc-900/70">
                            <tr>
                                <th class="px-4 py-3">Model</th>
                                <th class="px-4 py-3">Capabilities</th>
                                <th class="px-4 py-3 text-right">Context / Max Out</th>
                                <th class="px-4 py-3 text-right">Input / 1M</th>
                                <th class="px-4 py-3 text-right">Output / 1M</th>
                                <th class="px-4 py-3 text-right">Checked</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-800">
                            @foreach($provider->models as $model)
                                <tr>
                                    <td class="px-4 py-3">
                                        <p class="font-semibold text-zinc-900 dark:text-white">{{ $model->label }}</p>
                                        <code class="font-mono text-xs text-zinc-500">{{ $model->model_id }}</code>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach($model->enabledCapabilities() as $cap)
                                                <span class="rounded bg-zinc-100 px-1.5 py-0.5 font-mono text-[10px] text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $cap }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-xs">
                                        {{ number_format($model->context_window) }} / {{ number_format($model->max_output) }}
                                    </td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-xs">${{ number_format((float) $model->input_price_per_mtok, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-xs">${{ number_format((float) $model->output_price_per_mtok, 2) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-right font-mono text-xs text-zinc-500">{{ $model->checked_at?->format('Y-m-d') ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    </div>
</x-layouts.public>
