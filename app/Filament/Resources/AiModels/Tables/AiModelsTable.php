<?php

namespace App\Filament\Resources\AiModels\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AiModelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('provider_id')
            ->columns([
                TextColumn::make('provider.name')->badge()->sortable(),
                TextColumn::make('model_id')->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('label')->searchable(),
                TextColumn::make('input_price_per_mtok')->label('Input $/1M')->money('USD')->sortable(),
                TextColumn::make('output_price_per_mtok')->label('Output $/1M')->money('USD')->sortable(),
                TextColumn::make('context_window')->numeric()->sortable(),
                IconColumn::make('is_default')->label('Default')->boolean(),
                ToggleColumn::make('enabled'),
                TextColumn::make('checked_at')->date()->sortable(),
            ])
            ->filters([
                SelectFilter::make('provider')->relationship('provider', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
