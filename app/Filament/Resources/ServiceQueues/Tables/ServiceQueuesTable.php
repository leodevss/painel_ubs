<?php

namespace App\Filament\Resources\ServiceQueues\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ServiceQueuesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('name')->label('Fila')->searchable()->weight('bold'),
                TextColumn::make('prefix')->label('Senhas')->formatStateUsing(fn ($record) => "{$record->prefix}001 / {$record->priority_prefix}001"),
                TextColumn::make('unit.name')->label('UBS'),
                TextColumn::make('defaultRoom.display_name')->label('Sala padrão')->placeholder('—'),
                IconColumn::make('active')->label('Ativa')->boolean(),
            ])
            ->filters([SelectFilter::make('unit_id')->label('UBS')->relationship('unit', 'name')])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
