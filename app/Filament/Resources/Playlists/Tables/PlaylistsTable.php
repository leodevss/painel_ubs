<?php

namespace App\Filament\Resources\Playlists\Tables;

use App\Models\Playlist;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PlaylistsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Playlist')->searchable()->weight('bold'),
                TextColumn::make('items_count')->label('Itens')->counts('items'),
                TextColumn::make('where')->label('Onde')->state(fn (Playlist $r) => $r->all_units ? 'Todas as UBS' : $r->units->pluck('name')->join(', ')),
                TextColumn::make('starts_on')->label('Período')->state(fn (Playlist $r) => $r->starts_on || $r->ends_on
                    ? ($r->starts_on?->format('d/m') ?? '…').' a '.($r->ends_on?->format('d/m/Y') ?? '…')
                    : 'Sempre'),
                IconColumn::make('active')->label('Ativa')->boolean(),
            ])
            ->modifyQueryUsing(fn ($query) => $query->with('units:id,name'))
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
