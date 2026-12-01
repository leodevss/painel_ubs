<?php

namespace App\Livewire\Professional;

use App\Enums\TicketStatus;
use App\Models\Room;
use App\Models\ServiceQueue;
use App\Models\Ticket;
use App\Services\Queue\CallService;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use RuntimeException;

/** Tela do profissional: um clique para chamar. Funciona no celular. */
#[Layout('layouts.staff')]
#[Title('Atendimento')]
class Workstation extends Component
{
    public ?int $roomId = null;

    /** @var int[] */
    public array $queueIds = [];

    public bool $configuring = false;

    public ?int $forwardQueueId = null;

    public ?int $forwardRoomId = null;

    public bool $forwarding = false;

    public function mount(): void
    {
        abort_unless(auth()->user()->unit_id, 403, 'Seu usuário não está ligado a nenhuma UBS.');

        $saved = session('workstation', []);
        $this->roomId = $this->rooms->firstWhere('id', $saved['room'] ?? null)?->id;
        $this->queueIds = array_values(array_intersect($saved['queues'] ?? [], $this->queues->pluck('id')->all()));

        if (! $this->roomId || $this->queueIds === []) {
            $this->configuring = true;
            $this->queueIds = $this->queueIds ?: $this->queues->pluck('id')->all();
        }
    }

    #[Computed]
    public function rooms(): Collection
    {
        return Room::query()->where('unit_id', auth()->user()->unit_id)->where('active', true)->orderBy('sort')->orderBy('display_name')->get();
    }

    #[Computed]
    public function queues(): Collection
    {
        return ServiceQueue::query()->where('unit_id', auth()->user()->unit_id)->where('active', true)->orderBy('sort')->orderBy('name')->get();
    }

    #[Computed]
    public function room(): ?Room
    {
        return $this->rooms->firstWhere('id', $this->roomId);
    }

    #[Computed]
    public function current(): ?Ticket
    {
        if (! $this->room) {
            return null;
        }

        return Ticket::query()
            ->where('room_id', $this->roomId)
            ->where('user_id', auth()->id())
            ->whereIn('status', [TicketStatus::Called, TicketStatus::InService])
            ->with('visit:id,name,social_name,priority,only_ticket', 'queue:id,name')
            ->latest('called_at')
            ->first();
    }

    #[Computed]
    public function waiting(): Collection
    {
        return Ticket::query()
            ->where('unit_id', auth()->user()->unit_id)
            ->where('status', TicketStatus::Waiting)
            ->whereIn('service_queue_id', $this->queueIds ?: [0])
            ->where(fn ($q) => $q->whereNull('target_room_id')->orWhere('target_room_id', $this->roomId))
            ->with('visit:id,name,social_name,priority', 'queue:id,name')
            ->inCallOrder()
            ->limit(30)
            ->get();
    }

    /** Quantos este profissional já atendeu hoje. */
    #[Computed]
    public function attendedToday(): int
    {
        return Ticket::query()
            ->where('user_id', auth()->id())
            ->today()
            ->whereIn('status', [TicketStatus::Finished, TicketStatus::Forwarded])
            ->count();
    }

    public function saveSetup(): void
    {
        $this->validate([
            'roomId' => ['required', 'in:'.$this->rooms->pluck('id')->join(',')],
            'queueIds' => ['required', 'array', 'min:1'],
            'queueIds.*' => ['in:'.$this->queues->pluck('id')->join(',')],
        ], ['queueIds.required' => 'Escolha pelo menos uma fila.', 'roomId.required' => 'Escolha a sala.']);

        $this->queueIds = array_map('intval', $this->queueIds);
        session(['workstation' => ['room' => $this->roomId, 'queues' => $this->queueIds]]);
        $this->configuring = false;
        unset($this->room, $this->current, $this->waiting);
    }

    public function callNext(CallService $service): void
    {
        $this->run(function () use ($service) {
            $ticket = $service->callNext(auth()->user(), $this->room, $this->queueIds);

            if (! $ticket) {
                $this->dispatch('toast', message: 'Ninguém aguardando nas suas filas.', type: 'info');
            }
        });
    }

    public function recall(CallService $service): void
    {
        $this->run(fn () => $service->recall(auth()->user(), $this->current));
    }

    public function start(CallService $service): void
    {
        $this->run(fn () => $service->start(auth()->user(), $this->current));
    }

    public function finish(CallService $service): void
    {
        $this->run(fn () => $service->finish(auth()->user(), $this->current));
    }

    public function absent(CallService $service): void
    {
        $this->run(fn () => $service->markAbsent(auth()->user(), $this->current));
    }

    public function forward(CallService $service): void
    {
        $queue = $this->queues->firstWhere('id', $this->forwardQueueId);

        if (! $queue) {
            $this->addError('forwardQueueId', 'Escolha a fila de destino.');

            return;
        }

        $room = $this->forwardRoomId ? $this->rooms->firstWhere('id', $this->forwardRoomId) : null;

        $this->run(function () use ($service, $queue, $room) {
            $service->forward(auth()->user(), $this->current, $queue, $room);
            $this->dispatch('toast', message: "Encaminhado para {$queue->name}".($room ? " ({$room->display_name})" : '').'.', type: 'success');
        });

        $this->reset('forwarding', 'forwardQueueId', 'forwardRoomId');
    }

    private function run(callable $action): void
    {
        if (! $this->room) {
            $this->configuring = true;

            return;
        }

        try {
            $action();
        } catch (RuntimeException $e) {
            $this->dispatch('toast', message: $e->getMessage(), type: 'error');
        }

        unset($this->current, $this->waiting, $this->attendedToday);
    }

    public function render()
    {
        return view('livewire.professional.workstation');
    }
}
