<?php

namespace App\Filament\Resources\AiProviders\Tables;

use App\Models\AiProvider;
use App\Services\Registry\ProviderConnectionTester;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class AiProvidersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->columns([
                TextColumn::make('sort')->sortable(),
                TextColumn::make('slug')->badge()->fontFamily('mono')->searchable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('models_count')->counts('models')->label('Models'),
                ToggleColumn::make('enabled'),
            ])
            ->recordActions([
                Action::make('testConnection')
                    ->label('Test connection')
                    ->icon('heroicon-o-bolt')
                    ->color('gray')
                    ->action(function (AiProvider $record): void {
                        $result = app(ProviderConnectionTester::class)->test($record);

                        Notification::make()
                            ->title($result['ok'] ? 'Connection succeeded' : 'Connection failed')
                            ->body($result['message'].($result['latency_ms'] > 0 ? " ({$result['latency_ms']} ms)" : ''))
                            ->color($result['ok'] ? 'success' : 'danger')
                            ->send();
                    }),
                EditAction::make(),
            ]);
    }
}
