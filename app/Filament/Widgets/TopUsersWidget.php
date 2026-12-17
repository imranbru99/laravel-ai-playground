<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class TopUsersWidget extends TableWidget
{
    protected static ?int $sort = 3;

    protected static ?string $heading = 'Top Users by Runs';

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                return User::query()
                    ->select('users.*')
                    ->addSelect([
                        'runs_count' => DB::table('runs')
                            ->selectRaw('COUNT(*)')
                            ->whereColumn('runs.user_id', 'users.id'),
                        'total_spend_usd' => DB::table('runs')
                            ->selectRaw('COALESCE(SUM(cost_usd), 0)')
                            ->whereColumn('runs.user_id', 'users.id'),
                    ])
                    ->orderByDesc('runs_count')
                    ->limit(10);
            })
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('email'),
                TextColumn::make('runs_count')->label('Runs')->numeric(),
                TextColumn::make('total_spend_usd')->label('Est. Spend')->money('USD'),
            ])
            ->paginated(false);
    }
}
