<?php

namespace App\Filament\Resources\Runs;

use App\Filament\Resources\Runs\Pages\ManageRuns;
use App\Models\Run;
use App\Services\Audit\AuditLogger;
use App\Services\Settings\SettingsStore;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Displays run telemetry metadata only.
 * User prompts remain hidden from admins unless abuse_review_enabled is explicitly turned on,
 * and every abuse-review inspection is recorded in audit_logs.
 */
class RunResource extends Resource
{
    protected static ?string $model = Run::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Operations';

    protected static ?int $navigationSort = 4;

    protected static ?string $navigationLabel = 'Run Telemetry';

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
                TextColumn::make('ulid')->fontFamily('mono')->limit(12)->searchable(),
                TextColumn::make('user.email')->label('User')->placeholder('Guest demo')->searchable(),
                TextColumn::make('provider')->badge(),
                TextColumn::make('model')->fontFamily('mono'),
                TextColumn::make('mode')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('input_tokens')->label('In Tok')->numeric(),
                TextColumn::make('output_tokens')->label('Out Tok')->numeric(),
                TextColumn::make('cost_usd')->label('Est. Cost')->money('USD'),
                TextColumn::make('latency_ms')->label('Latency (ms)')->numeric(),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->recordActions([
                Action::make('inspectPromptForAbuse')
                    ->label('Abuse review')
                    ->icon('heroicon-o-eye')
                    ->color('warning')
                    ->visible(fn (): bool => app(SettingsStore::class)->getBool('abuse_review_enabled', false))
                    ->requiresConfirmation()
                    ->modalHeading('Audit-Logged Abuse Review')
                    ->modalDescription('Viewing this user prompt will be permanently recorded in the audit log.')
                    ->action(function (Run $record): void {
                        if (! app(SettingsStore::class)->getBool('abuse_review_enabled', false)) {
                            abort(403, 'Abuse review mode is disabled.');
                        }

                        app(AuditLogger::class)->log('abuse_review.view_prompt', $record, [
                            'run_ulid' => $record->ulid,
                            'run_user_id' => $record->user_id,
                        ]);

                        Notification::make()
                            ->title('Abuse review logged ('.$record->ulid.')')
                            ->body('Prompt: '.Str::limit($record->prompt, 400))
                            ->warning()
                            ->persistent()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRuns::route('/'),
        ];
    }
}
