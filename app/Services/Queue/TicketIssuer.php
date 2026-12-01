<?php

namespace App\Services\Queue;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\PatientVisit;
use App\Models\Room;
use App\Models\ServiceQueue;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Recepção: registra a chegada e gera a senha. */
class TicketIssuer
{
    /**
     * @param  array{name: string, social_name?: ?string, document?: ?string, priority?: string|Priority, only_ticket?: bool}  $patient
     */
    public function issue(Unit $unit, ServiceQueue $queue, array $patient, ?User $by = null, ?Room $targetRoom = null): Ticket
    {
        if ($queue->unit_id !== $unit->id) {
            throw new InvalidArgumentException('A fila não pertence a esta UBS.');
        }

        if ($targetRoom && $targetRoom->unit_id !== $unit->id) {
            throw new InvalidArgumentException('A sala não pertence a esta UBS.');
        }

        $priority = $patient['priority'] ?? Priority::None;
        $priority = $priority instanceof Priority ? $priority : Priority::from($priority);

        return DB::transaction(function () use ($unit, $queue, $patient, $priority, $by, $targetRoom) {
            // Trava a UBS: serializa a numeração das senhas.
            Unit::query()->whereKey($unit->id)->lockForUpdate()->first();

            $visit = PatientVisit::create([
                'tenant_id' => $unit->tenant_id,
                'unit_id' => $unit->id,
                'name' => trim($patient['name']),
                'social_name' => filled($patient['social_name'] ?? null) ? trim($patient['social_name']) : null,
                'document' => filled($patient['document'] ?? null) ? preg_replace('/\D/', '', $patient['document']) : null,
                'priority' => $priority,
                'only_ticket' => (bool) ($patient['only_ticket'] ?? false),
                'arrived_at' => now(),
                'created_by' => $by?->id,
            ]);

            $prefix = $priority->isPreferential() ? $queue->priority_prefix : $queue->prefix;
            $number = $this->nextNumber($unit, $prefix);

            $ticket = Ticket::create([
                'tenant_id' => $unit->tenant_id,
                'unit_id' => $unit->id,
                'visit_id' => $visit->id,
                'service_queue_id' => $queue->id,
                'target_room_id' => $targetRoom?->id,
                'issued_on' => today(),
                'prefix' => $prefix,
                'number' => $number,
                'code' => $prefix.str_pad((string) $number, 3, '0', STR_PAD_LEFT),
                'priority_rank' => $priority->rank(),
                'status' => TicketStatus::Waiting,
                'enqueued_at' => now(),
            ]);

            activity('fila')->causedBy($by)->performedOn($ticket)
                ->withProperties(['code' => $ticket->code, 'queue' => $queue->name])
                ->log('senha gerada');

            return $ticket;
        });
    }

    /** Numeração reinicia todo dia, por UBS e prefixo. */
    private function nextNumber(Unit $unit, string $prefix): int
    {
        $max = Ticket::query()
            ->withoutGlobalScopes()
            ->where('unit_id', $unit->id)
            ->whereDate('issued_on', today())
            ->where('prefix', $prefix)
            ->whereNull('parent_ticket_id')
            ->max('number');

        return ((int) $max) + 1;
    }
}
