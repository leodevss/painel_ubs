<?php

namespace App\Filament\Support;

use App\Models\Tenant;
use App\Models\Unit;
use Filament\Forms\Components\Select;

/** Campos repetidos em vários formulários. */
class Fields
{
    /** UBS: só as que o usuário pode ver. Já vem preenchida com a UBS do usuário. */
    public static function unit(string $name = 'unit_id'): Select
    {
        return Select::make($name)
            ->label('UBS')
            ->options(fn () => Unit::query()->visibleTo(auth()->user())->orderBy('name')->pluck('name', 'id'))
            ->default(function () {
                $user = auth()->user();
                $ids = Unit::query()->visibleTo($user)->pluck('id');

                return $user->unit_id ?? ($ids->count() === 1 ? $ids->first() : null);
            })
            ->searchable()
            ->preload()
            ->required()
            ->live();
    }

    /** Município: só aparece para o super admin (os demais usam o próprio). */
    public static function tenant(): Select
    {
        return Select::make('tenant_id')
            ->label('Município')
            ->options(fn () => Tenant::query()->orderBy('name')->pluck('name', 'id'))
            ->searchable()
            ->required()
            ->visible(fn () => auth()->user()->isSuperAdmin());
    }
}
