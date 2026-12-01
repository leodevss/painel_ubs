<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Playlist extends Model
{
    use BelongsToTenant;

    protected $fillable = ['tenant_id', 'name', 'all_units', 'starts_on', 'ends_on', 'active'];

    protected function casts(): array
    {
        return [
            'all_units' => 'boolean',
            'active' => 'boolean',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(PlaylistItem::class)->orderBy('position');
    }

    public function units(): BelongsToMany
    {
        return $this->belongsToMany(Unit::class);
    }

    /** Playlists ativas hoje para uma UBS. */
    public function scopeActiveFor(Builder $query, Unit $unit): Builder
    {
        $today = today()->toDateString();

        return $query
            ->where('tenant_id', $unit->tenant_id)
            ->where('active', true)
            ->where(fn ($q) => $q->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn ($q) => $q->whereNull('ends_on')->orWhere('ends_on', '>=', $today))
            ->where(fn ($q) => $q->where('all_units', true)->orWhereHas('units', fn ($u) => $u->whereKey($unit->id)));
    }
}
