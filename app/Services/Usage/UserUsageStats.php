<?php

namespace App\Services\Usage;

use App\Models\Run;
use App\Models\User;
use App\Services\Settings\SettingsStore;
use Illuminate\Support\Collection;

class UserUsageStats
{
    public function __construct(
        private readonly SettingsStore $settings,
    ) {}

    /**
     * @return array{
     *     total_runs: int,
     *     runs_today: int,
     *     daily_limit: int,
     *     total_input_tokens: int,
     *     total_output_tokens: int,
     *     total_cost_usd: string,
     *     by_provider: list<array{provider: string, runs: int, tokens: int, cost_usd: string, avg_latency_ms: int}>,
     *     by_day: list<array{date: string, runs: int, tokens: int, cost_usd: string}>
     * }
     */
    public function forUser(User $user, int $days = 14): array
    {
        $base = Run::query()->where('user_id', $user->id);

        $totalRuns = (clone $base)->count();
        $runsToday = (clone $base)->where('created_at', '>=', now()->startOfDay())->count();
        $totalInput = (int) (clone $base)->sum('input_tokens');
        $totalOutput = (int) (clone $base)->sum('output_tokens');
        $totalCost = number_format((float) (clone $base)->sum('cost_usd'), 6, '.', '');

        /** @var Collection<int, Run> $recentRuns */
        $recentRuns = (clone $base)
            ->where('created_at', '>=', now()->subDays($days - 1)->startOfDay())
            ->get(['provider', 'input_tokens', 'output_tokens', 'cost_usd', 'latency_ms', 'created_at']);

        $allRunsForProvider = (clone $base)
            ->get(['provider', 'input_tokens', 'output_tokens', 'cost_usd', 'latency_ms']);

        $byProvider = [];

        foreach ($allRunsForProvider->groupBy('provider') as $provider => $group) {
            $byProvider[] = [
                'provider' => (string) $provider,
                'runs' => $group->count(),
                'tokens' => (int) $group->sum('input_tokens') + (int) $group->sum('output_tokens'),
                'cost_usd' => number_format((float) $group->sum('cost_usd'), 6, '.', ''),
                'avg_latency_ms' => (int) round((float) ($group->whereNotNull('latency_ms')->avg('latency_ms') ?? 0)),
            ];
        }

        $groupedByDay = $recentRuns->groupBy(fn (Run $run): string => $run->created_at?->format('Y-m-d') ?? '');
        $byDay = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            /** @var Collection<int, Run> $dayRuns */
            $dayRuns = $groupedByDay->get($date, collect());

            $byDay[] = [
                'date' => $date,
                'runs' => $dayRuns->count(),
                'tokens' => (int) $dayRuns->sum('input_tokens') + (int) $dayRuns->sum('output_tokens'),
                'cost_usd' => number_format((float) $dayRuns->sum('cost_usd'), 6, '.', ''),
            ];
        }

        return [
            'total_runs' => $totalRuns,
            'runs_today' => $runsToday,
            'daily_limit' => $user->daily_run_limit ?? $this->settings->getInt('default_daily_run_limit', 100),
            'total_input_tokens' => $totalInput,
            'total_output_tokens' => $totalOutput,
            'total_cost_usd' => $totalCost,
            'by_provider' => $byProvider,
            'by_day' => $byDay,
        ];
    }
}
