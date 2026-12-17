<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\Users\Pages\ManageUsers;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->required()->maxLength(255),
                TextInput::make('email')->email()->required()->maxLength(255),
                Select::make('role')
                    ->options([
                        UserRole::User->value => UserRole::User->label(),
                        UserRole::Admin->value => UserRole::Admin->label(),
                    ])
                    ->required(),
                Select::make('status')
                    ->options([
                        UserStatus::Active->value => UserStatus::Active->label(),
                        UserStatus::Suspended->value => UserStatus::Suspended->label(),
                    ])
                    ->required(),
                TextInput::make('daily_run_limit')->numeric()->nullable()->helperText('Leave blank to use the platform default.'),
                Toggle::make('allow_platform_keys')->label('Allow platform API key fallback'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('daily_run_limit')->label('Daily Limit')->placeholder('Default'),
                IconColumn::make('allow_platform_keys')->label('Platform Keys')->boolean(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->after(function (User $record): void {
                        app(AuditLogger::class)->log('user.updated', $record, [
                            'role' => $record->role->value,
                            'status' => $record->status->value,
                            'daily_run_limit' => $record->daily_run_limit,
                        ]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageUsers::route('/'),
        ];
    }
}
