<?php

namespace App\Filament\Resources\AiProviders\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AiProviderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('slug')
                    ->required()
                    ->maxLength(40)
                    ->unique(ignoreRecord: true)
                    ->helperText('Provider driver slug: openai, anthropic, or gemini.'),
                TextInput::make('name')
                    ->required()
                    ->maxLength(100),
                TextInput::make('sort')
                    ->numeric()
                    ->default(0)
                    ->required(),
                Toggle::make('enabled')
                    ->default(true),
            ]);
    }
}
