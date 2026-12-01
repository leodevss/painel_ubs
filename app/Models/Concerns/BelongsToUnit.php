<?php

namespace App\Models\Concerns;

use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToUnit
{
    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    /** Restringe às UBS que o usuário pode ver (coordenador, recepção e profissional: só a sua). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $unitIds = $user->visibleUnitIds();

        return $unitIds === null ? $query : $query->whereIn($this->qualifyColumn('unit_id'), $unitIds);
    }
}
