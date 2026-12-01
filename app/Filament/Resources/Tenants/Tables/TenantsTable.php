<?php

namespace App\Filament\Resources\Tenants\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TenantsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Município')->searchable()->sortable(),
                TextColumn::make('state')->label('UF'),
                TextColumn::make('status')->badge(),
                TextColumn::make('units_count')->label('UBS')->counts('units'),
                TextColumn::make('users_count')->label('Usuários')->counts('users'),
                TextColumn::make('created_at')->label('Desde')->date('d/m/Y')->sortable(),
            ])
            ->recordActions([EditAction::make()]);
    }
}
