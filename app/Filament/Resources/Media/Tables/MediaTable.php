<?php

namespace App\Filament\Resources\Media\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;

class MediaTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('title')->label('Título')->searchable()->weight('bold'),
                TextColumn::make('kind')->label('Tipo')->badge(),
                TextColumn::make('size')->label('Tamanho')->formatStateUsing(fn ($state) => Number::fileSize((int) $state, 1)),
                TextColumn::make('tenant.name')->label('Município')->visible(fn () => auth()->user()->isSuperAdmin()),
                TextColumn::make('created_at')->label('Enviado em')->date('d/m/Y'),
                IconColumn::make('active')->label('Ativo')->boolean(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
