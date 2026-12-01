<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fila de atendimento ("Clínico geral", "Vacina"...). */
class ServiceQueue extends Model
{
    use BelongsToTenant, BelongsToUnit;

    protected $fillable = [
        'tenant_id', 'unit_id', 'name', 'prefix', 'priority_prefix',
        'default_room_id', 'sort', 'active',
    ];

    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function defaultRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'default_room_id');
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }
}
