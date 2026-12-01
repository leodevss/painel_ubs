<?php

namespace App\Models;

use App\Enums\Priority;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\BelongsToUnit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Chegada de um paciente na UBS. Não é prontuário: guarda só o necessário para chamar.
 */
class PatientVisit extends Model
{
    use BelongsToTenant, BelongsToUnit;

    public const ANONYMIZED_NAME = 'ANONIMIZADO';

    protected $fillable = [
        'tenant_id', 'unit_id', 'name', 'social_name', 'document',
        'priority', 'only_ticket', 'arrived_at', 'created_by', 'anonymized_at',
    ];

    protected $hidden = ['document'];

    protected function casts(): array
    {
        return [
            'priority' => Priority::class,
            'only_ticket' => 'boolean',
            'arrived_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class, 'visit_id');
    }

    /** Nome usado para chamar: o nome social tem precedência. */
    public function callingName(): string
    {
        return filled($this->social_name) ? $this->social_name : $this->name;
    }
}
