<?php

namespace App\Filament\Resources\Rooms\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->columns([
                TextColumn::make('display_name')->label('Nome na TV')->searchable()->weight('bold'),
                TextColumn::make('internal_type')->label('Uso interno')->placeholder('—'),
                TextColumn::make('unit.name')->label('UBS')->sortable(),
                IconColumn::make('active')->label('Ativa')->boolean(),
            ])
            ->filters([
                SelectFilter::make('unit_id')->label('UBS')->relationship('unit', 'name'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
