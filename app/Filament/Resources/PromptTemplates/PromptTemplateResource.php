<?php

namespace App\Filament\Resources\PromptTemplates;

use App\Filament\Resources\PromptTemplates\Pages\ManagePromptTemplates;
use App\Models\PromptTemplate;
use App\Services\Audit\AuditLogger;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class PromptTemplateResource extends Resource
{
    protected static ?string $model = PromptTemplate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')->required()->maxLength(180),
                TextInput::make('category')->required()->maxLength(60),
                Textarea::make('body')->rows(8)->required()->columnSpanFull(),
                Toggle::make('is_public')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('category')
            ->columns([
                TextColumn::make('category')->badge()->sortable(),
                TextColumn::make('title')->searchable()->sortable(),
                IconColumn::make('is_public')->boolean(),
                TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make()->after(fn (PromptTemplate $record) => app(AuditLogger::class)->log('template.updated', $record)),
                DeleteAction::make()->after(fn (PromptTemplate $record) => app(AuditLogger::class)->log('template.deleted', $record)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePromptTemplates::route('/'),
        ];
    }
}
