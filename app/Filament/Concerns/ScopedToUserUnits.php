<?php

namespace App\Filament\Concerns;

use Illuminate\Database\Eloquent\Builder;

/** Coordenador só vê a própria UBS; gestor vê todas do município (TenantScope já filtra). */
trait ScopedToUserUnits
{
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }
}
