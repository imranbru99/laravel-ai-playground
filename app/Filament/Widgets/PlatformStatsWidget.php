<?php

namespace App\Filament\Widgets;

use App\Enums\RunStatus;
use App\Models\Run;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class PlatformStatsWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $todayStart = now()->startOfDay();
        $monthStart = now()->startOfMonth();

        $runsToday = Run::query()->where('created_at', '>=', $todayStart)->count();
        $spendToday = (float) Run::query()->where('created_at', '>=', $todayStart)->sum('cost_usd');
        $spendMonth = (float) Run::query()->where('created_at', '>=', $monthStart)->sum('cost_usd');

        $last24hTotal = Run::query()->where('created_at', '>=', now()->subHours(24))->count();
        $last24hFailed = Run::query()
            ->where('created_at', '>=', now()->subHours(24))
            ->where('status', RunStatus::Failed->value)
            ->count();
        $errorRate = $last24hTotal > 0 ? round(($last24hFailed / $last24hTotal) * 100, 1) : 0.0;

        return [
            Stat::make('Runs Today', number_format($runsToday)),
            Stat::make('Est. Spend Today', '$'.number_format($spendToday, 4)),
            Stat::make('Est. Spend This Month', '$'.number_format($spendMonth, 4)),
            Stat::make('Error Rate (24h)', $errorRate.'%')
                ->color($errorRate > 10 ? 'danger' : 'success'),
        ];
    }
}
