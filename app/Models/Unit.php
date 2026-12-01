<?php

namespace App\Models;

use App\Enums\CallMode;
use App\Models\Concerns\BelongsToTenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/** UBS. */
class Unit extends Model
{
    use BelongsToTenant, LogsActivity;

    protected $fillable = [
        'tenant_id', 'name', 'address', 'phone', 'opens_at', 'closes_at',
        'call_mode', 'voice_rate', 'voice_volume', 'voice_repeat',
        'recall_limit', 'call_display_seconds', 'active',
    ];

    protected function casts(): array
    {
        return [
            'call_mode' => CallMode::class,
            'voice_rate' => 'float',
            'voice_volume' => 'float',
            'voice_repeat' => 'integer',
            'recall_limit' => 'integer',
            'call_display_seconds' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('sort')->orderBy('display_name');
    }

    public function queues(): HasMany
    {
        return $this->hasMany(ServiceQueue::class)->orderBy('sort')->orderBy('name');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function playlists(): BelongsToMany
    {
        return $this->belongsToMany(Playlist::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $ids = $user->visibleUnitIds();

        return $ids === null ? $query : $query->whereIn('id', $ids);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty()->useLogName('ubs');
    }
}
