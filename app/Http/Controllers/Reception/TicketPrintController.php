<?php

namespace App\Http\Controllers\Reception;

use App\Http\Controllers\Controller;
use App\Models\Ticket;
use Illuminate\Http\Request;

/** Senha para impressora térmica (80 mm). Sem nome do paciente no papel. */
class TicketPrintController extends Controller
{
    public function __invoke(Request $request, Ticket $ticket)
    {
        abort_unless($request->user()->canAccessUnit($ticket->unit_id), 403);

        return view('reception.print', [
            'ticket' => $ticket->load('unit', 'queue', 'unit.tenant'),
            'ahead' => Ticket::query()
                ->where('unit_id', $ticket->unit_id)
                ->where('service_queue_id', $ticket->service_queue_id)
                ->waiting()
                ->where(fn ($q) => $q->where('priority_rank', '>', $ticket->priority_rank)
                    ->orWhere(fn ($q) => $q->where('priority_rank', $ticket->priority_rank)->where('enqueued_at', '<', $ticket->enqueued_at)))
                ->count(),
        ]);
    }
}
