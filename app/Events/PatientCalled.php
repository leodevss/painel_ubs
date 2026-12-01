<?php

namespace App\Events;

use App\Models\Call;
use App\Services\Tv\CallPayload;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/** Enviado na hora (sem fila) para a TV receber em menos de 1 segundo. */
class PatientCalled implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Call $call) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('unit.'.$this->call->unit_id)];
    }

    public function broadcastAs(): string
    {
        return 'patient.called';
    }

    public function broadcastWith(): array
    {
        return CallPayload::make($this->call);
    }
}
