<?php

namespace App\Filament\Resources\AiModels\Schemas;

use App\Enums\Capability;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class AiModelForm
{
    public static function configure(Schema $schema): Schema
    {
        $capabilityToggles = [];

        foreach (Capability::cases() as $capability) {
            $capabilityToggles[] = Toggle::make("capabilities.{$capability->value}")
                ->label($capability->label())
                ->default($capability !== Capability::Reasoning);
        }

        return $schema
            ->components([
                Section::make('Model Identity')
                    ->columns(2)
                    ->schema([
                        Select::make('provider_id')
                            ->relationship('provider', 'name')
                            ->required()
                            ->searchable()
                            ->preload(),
                        TextInput::make('model_id')
                            ->label('API Model ID')
                            ->required()
                            ->maxLength(120),
                        TextInput::make('label')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
                        Toggle::make('enabled')->default(true),
                        Toggle::make('is_default')->label('Default for provider')->default(false),
                        Toggle::make('is_demo_allowed')->label('Allow in guest demo')->default(false),
                        DatePicker::make('checked_at')->label('Pricing checked date')->default(now()),
                    ]),
                Section::make('Limits & Pricing (USD per 1M tokens)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('context_window')->numeric()->required()->default(128000),
                        TextInput::make('max_output')->numeric()->required()->default(16384),
                        TextInput::make('input_price_per_mtok')->numeric()->step('0.0001')->prefix('$')->required(),
                        TextInput::make('output_price_per_mtok')->numeric()->step('0.0001')->prefix('$')->required(),
                    ]),
                Section::make('Capabilities')
                    ->description('Controls which playground parameters and advanced labs are enabled for this model.')
                    ->columns(3)
                    ->schema($capabilityToggles),
            ]);
    }
}
