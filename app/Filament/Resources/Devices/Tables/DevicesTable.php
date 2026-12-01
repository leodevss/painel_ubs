<?php

namespace App\Filament\Resources\Devices\Tables;

use App\Filament\Resources\Devices\Actions\PairingLink;
use App\Models\Device;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->poll('30s')
            ->columns([
                TextColumn::make('name')->label('TV')->searchable()->weight('bold'),
                TextColumn::make('unit.name')->label('UBS'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Device $r) => match (true) {
                        $r->revoked_at !== null => 'Revogada',
                        $r->last_seen_at === null => 'Nunca conectou',
                        $r->isOnline() => 'Online',
                        default => 'Offline',
                    })
                    ->color(fn (string $state) => match ($state) {
                        'Online' => 'success',
                        'Offline' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('last_seen_at')->label('Última conexão')->since()->placeholder('—'),
                TextColumn::make('media')->label('Vídeos guardados')->state(fn (Device $r) => "{$r->media_cached} de {$r->media_expected}"),
                TextColumn::make('version')->label('Versão')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('last_ip')->label('IP')->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                ActionGroup::make([
                    Action::make('pair')
                        ->label('Gerar novo link de vinculação')
                        ->icon(Heroicon::OutlinedLink)
                        ->requiresConfirmation()
                        ->modalDescription('O link antigo deixa de funcionar e a TV precisará ser vinculada de novo.')
                        ->action(fn (Device $record) => PairingLink::issueAndNotify($record)),
                    Action::make('revoke')
                        ->label('Revogar acesso')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->visible(fn (Device $record) => $record->revoked_at === null)
                        ->requiresConfirmation()
                        ->action(function (Device $record) {
                            $record->update(['revoked_at' => now()]);
                            Notification::make()->title('Acesso da TV revogado')->success()->send();
                        }),
                    EditAction::make(),
                    DeleteAction::make(),
                ]),
            ]);
    }
}
