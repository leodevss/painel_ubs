<?php

namespace App\Livewire\Reception;

use App\Enums\Priority;
use App\Enums\TicketStatus;
use App\Models\Room;
use App\Models\ServiceQueue;
use App\Models\Ticket;
use App\Models\Unit;
use App\Services\Queue\TicketIssuer;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Recepção: registrar chegada, gerar senha, ver a fila em tempo real. */
#[Layout('layouts.staff')]
#[Title('Recepção')]
class Desk extends Component
{
    public ?int $unitId = null;

    public string $name = '';

    public string $socialName = '';

    public string $document = '';

    public string $priority = 'nenhuma';

    public bool $onlyTicket = false;

    public ?int $queueId = null;

    public ?int $targetRoomId = null;

    public bool $printAfter = false;

    public bool $showSocial = false;

    public ?int $lastTicketId = null;

    public string $filter = 'todos';

    public function mount(): void
    {
        $user = auth()->user();
        $this->unitId = $user->unit_id ?? $this->units->first()?->id;
        abort_unless($this->unitId, 403, 'Seu usuário não está ligado a nenhuma UBS.');
        $this->queueId = $this->queues->first()?->id;
        $this->printAfter = (bool) session('reception.print_after', false);
    }

    #[Computed]
    public function units(): Collection
    {
        return Unit::query()->visibleTo(auth()->user())->where('active', true)->orderBy('name')->get();
    }

    #[Computed]
    public function unit(): Unit
    {
        $unit = $this->units->firstWhere('id', $this->unitId);
        abort_unless($unit, 403);

        return $unit;
    }

    #[Computed]
    public function queues(): Collection
    {
        return ServiceQueue::query()->where('unit_id', $this->unitId)->where('active', true)->orderBy('sort')->orderBy('name')->get();
    }

    #[Computed]
    public function rooms(): Collection
    {
        return Room::query()->where('unit_id', $this->unitId)->where('active', true)->orderBy('sort')->orderBy('display_name')->get();
    }

    #[Computed]
    public function tickets(): Collection
    {
        return Ticket::query()
            ->where('unit_id', $this->unitId)
            ->today()
            ->whereIn('status', TicketStatus::open())
            ->when($this->filter !== 'todos', fn ($q) => $q->where('service_queue_id', (int) $this->filter))
            ->with(['visit:id,name,social_name,priority,only_ticket', 'queue:id,name', 'room:id,display_name', 'targetRoom:id,display_name'])
            ->orderByRaw("FIELD(status, 'em_atendimento', 'chamado', 'aguardando')")
            ->inCallOrder()
            ->get();
    }

    #[Computed]
    public function stats(): array
    {
        $today = Ticket::query()->where('unit_id', $this->unitId)->today();

        $avgWait = (clone $today)->whereNotNull('first_called_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, enqueued_at, first_called_at)) AS s')->value('s');

        return [
            'waiting' => (clone $today)->where('status', TicketStatus::Waiting)->count(),
            'in_service' => (clone $today)->whereIn('status', [TicketStatus::Called, TicketStatus::InService])->count(),
            'attended' => (clone $today)->whereIn('status', [TicketStatus::Finished, TicketStatus::Forwarded])->count(),
            'absent' => (clone $today)->where('status', TicketStatus::Absent)->count(),
            'avg_wait' => $avgWait !== null ? (int) round($avgWait / 60) : null,
        ];
    }

    /** Quantos aguardam em cada fila (abas da lista). */
    #[Computed]
    public function queueCounts(): array
    {
        return Ticket::query()
            ->where('unit_id', $this->unitId)
            ->today()
            ->where('status', TicketStatus::Waiting)
            ->selectRaw('service_queue_id, COUNT(*) AS total')
            ->groupBy('service_queue_id')
            ->pluck('total', 'service_queue_id')
            ->all();
    }

    /** Posição do último paciente cadastrado na fila dele. */
    #[Computed]
    public function lastTicketPosition(): ?int
    {
        $t = $this->lastTicket;

        if (! $t || $t->status !== TicketStatus::Waiting) {
            return null;
        }

        return 1 + Ticket::query()
            ->where('unit_id', $t->unit_id)
            ->where('service_queue_id', $t->service_queue_id)
            ->waiting()
            ->where(fn ($q) => $q->where('priority_rank', '>', $t->priority_rank)
                ->orWhere(fn ($q) => $q->where('priority_rank', $t->priority_rank)->where('enqueued_at', '<', $t->enqueued_at)))
            ->count();
    }

    #[Computed]
    public function lastTicket(): ?Ticket
    {
        return $this->lastTicketId ? Ticket::with('queue')->find($this->lastTicketId) : null;
    }

    public function updatedUnitId(): void
    {
        unset($this->unit, $this->queues, $this->rooms);
        $this->queueId = $this->queues->first()?->id;
        $this->targetRoomId = null;
        $this->filter = 'todos';
    }

    public function updatedPrintAfter(bool $value): void
    {
        session(['reception.print_after' => $value]);
    }

    public function issue(TicketIssuer $issuer): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'socialName' => ['nullable', 'string', 'max:120'],
            'document' => ['nullable', 'string', 'max:20', 'regex:/^[\d.\-\s]*$/'],
            'priority' => ['required', Rule::enum(Priority::class)],
            'queueId' => ['required', Rule::in($this->queues->pluck('id'))],
            'targetRoomId' => ['nullable', Rule::in($this->rooms->pluck('id'))],
        ], [], [
            'name' => 'nome', 'socialName' => 'nome social', 'document' => 'CPF/CNS', 'queueId' => 'fila',
        ]);

        $ticket = $issuer->issue(
            $this->unit,
            $this->queues->firstWhere('id', $data['queueId']),
            [
                'name' => $data['name'],
                'social_name' => $data['socialName'] ?: null,
                'document' => $data['document'] ?: null,
                'priority' => $data['priority'],
                'only_ticket' => $this->onlyTicket,
            ],
            auth()->user(),
            $data['targetRoomId'] ? $this->rooms->firstWhere('id', $data['targetRoomId']) : null,
        );

        $this->lastTicketId = $ticket->id;
        $this->reset('name', 'socialName', 'document', 'priority', 'onlyTicket', 'targetRoomId', 'showSocial');
        unset($this->tickets, $this->stats, $this->lastTicket, $this->queueCounts, $this->lastTicketPosition);

        if ($this->printAfter) {
            $this->dispatch('print-ticket', url: route('reception.print', $ticket));
        }

        $this->dispatch('focus-name');
    }

    public function cancel(int $ticketId): void
    {
        $ticket = Ticket::query()->where('unit_id', $this->unitId)->findOrFail($ticketId);

        if ($ticket->status === TicketStatus::Waiting) {
            $ticket->update(['status' => TicketStatus::Absent, 'finished_at' => now()]);
            activity('fila')->causedBy(auth()->user())->performedOn($ticket)->withProperties(['code' => $ticket->code])->log('senha cancelada na recepção');
        }

        unset($this->tickets, $this->stats, $this->queueCounts);
    }

    public function render()
    {
        return view('livewire.reception.desk', [
            'priorities' => Priority::cases(),
        ]);
    }
}
