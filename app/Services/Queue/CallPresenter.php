<?php

namespace App\Services\Queue;

use App\Enums\CallMode;
use App\Enums\TicketStatus;
use App\Models\Ticket;

/**
 * Decide o que aparece na TV para um ticket, aplicando as regras de LGPD:
 *  - nome abreviado, nunca completo; nome social tem precedência;
 *  - paciente "só senha" nunca tem nome exibido;
 *  - homônimos na fila: mostra também a senha;
 *  - sala, nunca especialidade (o nome da sala vem de rooms.display_name).
 */
class CallPresenter
{
    public function __construct(private NameAbbreviator $abbreviator) {}

    /** @return array{name: ?string, code: ?string} */
    public function present(Ticket $ticket): array
    {
        $ticket->loadMissing('visit', 'unit');
        $mode = $ticket->unit->call_mode ?? CallMode::Both;
        $visit = $ticket->visit;

        if ($mode === CallMode::Ticket || $visit->only_ticket) {
            return ['name' => null, 'code' => $ticket->code];
        }

        $name = $this->abbreviator->abbreviate($visit->callingName());

        if ($name === '') {
            return ['name' => null, 'code' => $ticket->code];
        }

        $showCode = $mode === CallMode::Both || $this->hasHomonym($ticket, $name);

        return ['name' => $name, 'code' => $showCode ? $ticket->code : null];
    }

    /**
     * Frase falada na TV, no jeito que a recepção falaria:
     * "Maria S., senha C 14, por favor, compareça à Sala 3."
     * "Senha T 2, por favor, compareça ao Consultório 1."
     */
    public function speech(?string $name, ?string $code, string $room): string
    {
        $who = [];

        if ($name) {
            // Caixa alta faz algumas vozes soletrarem: "MARIA S." -> "Maria S."
            $who[] = mb_convert_case(mb_strtolower($name), MB_CASE_TITLE);
        }

        if ($code) {
            $who[] = 'senha '.$this->spellCode($code);
        }

        $phrase = implode(', ', $who);
        $phrase = mb_strtoupper(mb_substr($phrase, 0, 1)).mb_substr($phrase, 1);

        return "{$phrase}, por favor, compareça {$this->toRoom($room)}.";
    }

    /** "Sala 3" -> "à Sala 3"; "Consultório 2" -> "ao Consultório 2". */
    public function toRoom(string $room): string
    {
        $first = mb_strtolower(strtok($room, ' ') ?: $room);
        $feminine = in_array($first, ['sala', 'recepção', 'triagem', 'farmácia', 'unidade', 'clínica', 'mesa', 'cabine'], true)
            || (str_ends_with($first, 'a') && ! in_array($first, ['guichê', 'dia'], true));

        return ($feminine ? 'à ' : 'ao ').$room;
    }

    /** "N012" -> "N 12" (lido como "ene doze"). */
    public function spellCode(string $code): string
    {
        if (preg_match('/^([A-Z]+)0*(\d+)$/', $code, $m)) {
            return implode(' ', str_split($m[1])).' '.$m[2];
        }

        return $code;
    }

    private function hasHomonym(Ticket $ticket, string $name): bool
    {
        return Ticket::query()
            ->where('unit_id', $ticket->unit_id)
            ->whereDate('issued_on', $ticket->issued_on)
            ->whereIn('status', TicketStatus::open())
            ->whereKeyNot($ticket->id)
            ->where('visit_id', '!=', $ticket->visit_id)
            ->with('visit:id,name,social_name')
            ->get()
            ->contains(fn (Ticket $other) => $this->abbreviator->abbreviate($other->visit->callingName()) === $name);
    }
}
