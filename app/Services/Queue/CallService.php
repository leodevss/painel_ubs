<?php

namespace App\Services\Queue;

use App\Enums\TicketStatus;
use App\Events\PatientCalled;
use App\Models\Call;
use App\Models\Room;
use App\Models\ServiceQueue;
use App\Models\Ticket;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Tela do profissional: chamar, rechamar, atender, finalizar, ausente, encaminhar. */
class CallService
{
    public function __construct(private CallPresenter $presenter) {}

    /**
     * Chama o próximo paciente respeitando prioridade e ordem de chegada.
     * A UBS fica travada durante a seleção para que dois consultórios
     * nunca chamem o mesmo paciente.
     *
     * @param  int[]  $queueIds  filas atendidas por esta sala
     */
    public function callNext(User $user, Room $room, array $queueIds): ?Ticket
    {
        $call = DB::transaction(function () use ($user, $room, $queueIds) {
            Unit::query()->whereKey($room->unit_id)->lockForUpdate()->first();

            // Quem chama o próximo encerra o atendimento atual desta sala.
            $this->currentFor($user, $room)?->each(fn (Ticket $t) => $this->close($t, $user));

            $ticket = Ticket::query()
                ->where('unit_id', $room->unit_id)
                ->where('status', TicketStatus::Waiting)
                ->whereIn('service_queue_id', $queueIds)
                ->where(fn ($q) => $q->whereNull('target_room_id')->orWhere('target_room_id', $room->id))
                ->inCallOrder()
                ->lockForUpdate()
                ->first();

            if (! $ticket) {
                return null;
            }

            $ticket->forceFill([
                'status' => TicketStatus::Called,
                'room_id' => $room->id,
                'user_id' => $user->id,
                'call_count' => 1,
                'called_at' => now(),
                'first_called_at' => $ticket->first_called_at ?? now(),
            ])->save();

            return $this->registerCall($ticket, $room, $user, 1);
        });

        if (! $call) {
            return null;
        }

        $this->broadcast($call);

        return $call->ticket;
    }

    public function recall(User $user, Ticket $ticket): Ticket
    {
        $call = DB::transaction(function () use ($user, $ticket) {
            $ticket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($ticket->status !== TicketStatus::Called) {
                throw new RuntimeException('Só é possível rechamar um paciente que está sendo chamado.');
            }

            $limit = $ticket->unit->recall_limit;

            if ($ticket->call_count >= $limit) {
                throw new RuntimeException("Limite de {$limit} chamadas atingido. Marque como não compareceu.");
            }

            $ticket->forceFill(['call_count' => $ticket->call_count + 1, 'called_at' => now()])->save();

            return $this->registerCall($ticket, $ticket->room, $user, $ticket->call_count);
        });

        $this->broadcast($call);

        return $call->ticket;
    }

    public function start(User $user, Ticket $ticket): Ticket
    {
        $this->assertStatus($ticket, [TicketStatus::Called]);
        $ticket->forceFill(['status' => TicketStatus::InService, 'started_at' => now()])->save();
        $this->log($user, $ticket, 'atendimento iniciado');

        return $ticket;
    }

    public function finish(User $user, Ticket $ticket): Ticket
    {
        $this->assertStatus($ticket, [TicketStatus::Called, TicketStatus::InService]);
        $this->close($ticket, $user);

        return $ticket;
    }

    public function markAbsent(User $user, Ticket $ticket): Ticket
    {
        $this->assertStatus($ticket, [TicketStatus::Called]);
        $ticket->forceFill(['status' => TicketStatus::Absent, 'finished_at' => now()])->save();
        $this->log($user, $ticket, 'não compareceu');

        return $ticket;
    }

    /** Ex.: triagem -> consultório. O paciente mantém a mesma senha na nova fila. */
    public function forward(User $user, Ticket $ticket, ServiceQueue $queue, ?Room $room = null): Ticket
    {
        $this->assertStatus($ticket, [TicketStatus::Called, TicketStatus::InService]);

        if ($queue->unit_id !== $ticket->unit_id || ($room && $room->unit_id !== $ticket->unit_id)) {
            throw new RuntimeException('Fila ou sala de outra UBS.');
        }

        return DB::transaction(function () use ($user, $ticket, $queue, $room) {
            $ticket->forceFill([
                'status' => TicketStatus::Forwarded,
                'started_at' => $ticket->started_at ?? $ticket->called_at,
                'finished_at' => now(),
            ])->save();

            $child = $ticket->replicate([
                'room_id', 'user_id', 'call_count', 'first_called_at', 'called_at', 'started_at', 'finished_at',
            ])->fill([
                'parent_ticket_id' => $ticket->id,
                'service_queue_id' => $queue->id,
                'target_room_id' => $room?->id,
                'status' => TicketStatus::Waiting,
                'enqueued_at' => now(),
            ]);
            $child->save();

            $this->log($user, $ticket, 'encaminhado', ['para_fila' => $queue->name, 'para_sala' => $room?->display_name]);

            return $child;
        });
    }

    /** Ticket em chamada/atendimento nesta sala por este profissional. */
    public function currentFor(User $user, Room $room)
    {
        return Ticket::query()
            ->where('room_id', $room->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [TicketStatus::Called, TicketStatus::InService])
            ->get();
    }

    private function close(Ticket $ticket, User $user): void
    {
        $ticket->forceFill([
            'status' => TicketStatus::Finished,
            'started_at' => $ticket->started_at ?? $ticket->called_at,
            'finished_at' => now(),
        ])->save();
        $this->log($user, $ticket, 'atendimento finalizado');
    }

    private function registerCall(Ticket $ticket, Room $room, User $user, int $attempt): Call
    {
        $shown = $this->presenter->present($ticket);

        $call = Call::create([
            'tenant_id' => $ticket->tenant_id,
            'unit_id' => $ticket->unit_id,
            'ticket_id' => $ticket->id,
            'room_id' => $room->id,
            'user_id' => $user->id,
            'display_name' => $shown['name'],
            'display_code' => $shown['code'],
            'attempt' => $attempt,
            'called_at' => now(),
        ]);

        $this->log($user, $ticket, $attempt > 1 ? 'rechamou' : 'chamou', ['sala' => $room->display_name, 'tentativa' => $attempt]);

        return $call->setRelation('ticket', $ticket)->setRelation('room', $room);
    }

    private function broadcast(Call $call): void
    {
        DB::afterCommit(fn () => rescue(fn () => broadcast(new PatientCalled($call)), report: true));
    }

    private function assertStatus(Ticket $ticket, array $allowed): void
    {
        if (! in_array($ticket->status, $allowed, true)) {
            throw new RuntimeException("Ação indisponível: a senha {$ticket->code} está \"{$ticket->status->getLabel()}\".");
        }
    }

    private function log(User $user, Ticket $ticket, string $what, array $props = []): void
    {
        activity('fila')->causedBy($user)->performedOn($ticket)
            ->withProperties(['code' => $ticket->code] + $props)
            ->log($what);
    }
}
