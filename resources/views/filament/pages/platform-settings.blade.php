<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        <div class="grid gap-6 md:grid-cols-2">
            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 class="text-base font-semibold">Site Identity</h2>
                <div class="mt-4 space-y-4">
                    <div>
                        <label class="block text-sm font-medium">Site Name</label>
                        <input type="text" wire:model="site_name" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Tagline</label>
                        <input type="text" wire:model="site_tagline" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Maintenance Banner (optional)</label>
                        <input type="text" wire:model="maintenance_banner" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 class="text-base font-semibold">Guest Demo Mode</h2>
                <div class="mt-4 space-y-4">
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" wire:model="demo_enabled" class="rounded border-gray-300">
                        <span>Enable public guest demo (off by default; cheap models only)</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium">Max Output Tokens</label>
                            <input type="number" wire:model="demo_max_output_tokens" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Runs / IP / Day</label>
                            <input type="number" wire:model="demo_runs_per_ip_per_day" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-gray-900">
                <h2 class="text-base font-semibold">Platform Budgets &amp; Rate Limits</h2>
                <div class="mt-4 grid grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium">Daily Budget Cap (USD)</label>
                        <input type="text" wire:model="daily_budget_usd" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-mono text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Monthly Budget Cap (USD)</label>
                        <input type="text" wire:model="monthly_budget_usd" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 font-mono text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Default Daily Run Limit</label>
                        <input type="number" wire:model="default_daily_run_limit" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Rate Limit / Minute</label>
                        <input type="number" wire:model="rate_limit_per_minute" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Max Concurrent Streams / User</label>
                        <input type="number" wire:model="max_concurrent_streams_per_user" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Data Retention (Days)</label>
                        <input type="number" wire:model="data_retention_days" class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-gray-700 dark:bg-gray-950">
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-amber-200 bg-amber-50/40 p-6 shadow-sm dark:border-amber-900 dark:bg-amber-950/20">
                <h2 class="text-base font-semibold">Privacy &amp; Abuse Review</h2>
                <p class="mt-2 text-xs text-gray-600 dark:text-gray-400">
                    User prompts are hidden from administrators by default. Enabling abuse review allows inspecting specific run prompts and logs every single view to the Audit Log.
                </p>
                <label class="mt-4 flex items-center gap-2 text-sm font-medium">
                    <input type="checkbox" wire:model="abuse_review_enabled" class="rounded border-gray-300">
                    <span>Allow logged abuse-review prompt inspection</span>
                </label>
            </div>
        </div>

        <div>
            <x-filament::button type="submit">Save Settings</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
