<?php

namespace App\Filament\Widgets;

use App\Models\AiModel;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ModelLatencyWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Latency & Volume by Model';

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                return AiModel::query()
                    ->with('provider')
                    ->select('ai_models.*')
                    ->addSelect([
                        'runs_count' => DB::table('runs')
                            ->selectRaw('COUNT(*)')
                            ->whereColumn('runs.model', 'ai_models.model_id'),
                        'avg_latency_ms' => DB::table('runs')
                            ->selectRaw('COALESCE(ROUND(AVG(latency_ms)), 0)')
                            ->whereColumn('runs.model', 'ai_models.model_id')
                            ->whereNotNull('latency_ms'),
                    ])
                    ->orderByDesc('runs_count')
                    ->limit(10);
            })
            ->columns([
                TextColumn::make('provider.name')->badge()->label('Provider'),
                TextColumn::make('model_id')->fontFamily('mono')->label('Model'),
                TextColumn::make('runs_count')->label('Runs')->numeric(),
                TextColumn::make('avg_latency_ms')->label('Avg Latency (ms)')->numeric(),
            ])
            ->paginated(false);
    }
}
