<?php

namespace App\Filament\Resources\Users\Tables;

use App\Enums\Role;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->label('Nome')->searchable()->sortable(),
                TextColumn::make('email')->label('E-mail')->searchable(),
                TextColumn::make('role')->label('Perfil')->badge()->formatStateUsing(fn (Role $state) => $state->label()),
                TextColumn::make('unit.name')->label('UBS')->placeholder('Todas'),
                TextColumn::make('tenant.name')->label('Município')->visible(fn () => auth()->user()->isSuperAdmin()),
                TextColumn::make('last_login_at')->label('Último acesso')->since()->placeholder('nunca'),
                IconColumn::make('active')->label('Ativo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('role')->label('Perfil')->options(Role::options()),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}
