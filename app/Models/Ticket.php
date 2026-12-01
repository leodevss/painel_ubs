<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Senha (N001, P003...). */
class Ticket extends Model
{
    use BelongsToTenant, BelongsToUnit;

    protected $fillable = [
        'tenant_id', 'unit_id', 'visit_id', 'service_queue_id', 'parent_ticket_id',
        'target_room_id', 'room_id', 'user_id', 'issued_on', 'prefix', 'number', 'code',
        'priority_rank', 'status', 'call_count', 'enqueued_at', 'first_called_at',
        'called_at', 'started_at', 'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => TicketStatus::class,
            'issued_on' => 'date',
            'enqueued_at' => 'datetime',
            'first_called_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function visit(): BelongsTo
    {
        return $this->belongsTo(PatientVisit::class, 'visit_id');
    }

    public function queue(): BelongsTo
    {
        return $this->belongsTo(ServiceQueue::class, 'service_queue_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function targetRoom(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'target_room_id');
    }

    public function professional(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'parent_ticket_id');
    }

    public function calls(): HasMany
    {
        return $this->hasMany(Call::class);
    }

    public function scopeToday(Builder $query): Builder
    {
        return $query->whereDate('issued_on', today());
    }

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where('status', TicketStatus::Waiting);
    }

    /** Ordem legal de chamada: prioridade (80+ > demais) e depois ordem de chegada. */
    public function scopeInCallOrder(Builder $query): Builder
    {
        return $query->orderByDesc('priority_rank')->orderBy('enqueued_at')->orderBy('id');
    }

    public function waitingMinutes(): int
    {
        return (int) $this->enqueued_at->diffInMinutes(now());
    }
}
