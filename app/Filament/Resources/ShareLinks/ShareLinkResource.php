<?php

namespace App\Filament\Resources\ShareLinks;

use App\Filament\Resources\ShareLinks\Pages\ManageShareLinks;
use App\Models\ShareLink;
use App\Services\Audit\AuditLogger;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ShareLinkResource extends Resource
{
    protected static ?string $model = ShareLink::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.email')->label('Owner')->searchable(),
                TextColumn::make('token')->fontFamily('mono')->limit(16),
                TextColumn::make('views')->numeric()->sortable(),
                TextColumn::make('expires_at')->dateTime()->placeholder('Never'),
                TextColumn::make('revoked_at')->dateTime()->placeholder('Active'),
            ])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->color('danger')
                    ->visible(fn (ShareLink $record): bool => $record->revoked_at === null)
                    ->requiresConfirmation()
                    ->action(function (ShareLink $record): void {
                        $record->forceFill(['revoked_at' => now()])->save();
                        app(AuditLogger::class)->log('share_link.revoked', $record);
                        Notification::make()->title('Share link revoked')->success()->send();
                    }),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageShareLinks::route('/'),
        ];
    }
}
