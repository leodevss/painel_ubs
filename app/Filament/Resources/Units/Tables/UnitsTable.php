<?php

namespace App\Filament\Resources\Units\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UnitsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('UBS')->searchable()->sortable(),
                TextColumn::make('tenant.name')->label('Município')->visible(fn () => auth()->user()->isSuperAdmin()),
                TextColumn::make('call_mode')->label('Chamada')->badge(),
                TextColumn::make('rooms_count')->label('Salas')->counts('rooms'),
                TextColumn::make('devices_count')->label('TVs')->counts('devices'),
                IconColumn::make('active')->label('Ativa')->boolean(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
