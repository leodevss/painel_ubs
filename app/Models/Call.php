<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Registro de cada chamada exibida na TV (também serve de log "quem chamou"). */
class Call extends Model
{
    use BelongsToTenant, BelongsToUnit;

    protected $fillable = [
        'tenant_id', 'unit_id', 'ticket_id', 'room_id', 'user_id',
        'display_name', 'display_code', 'attempt', 'called_at',
    ];

    protected function casts(): array
    {
        return ['called_at' => 'datetime'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
