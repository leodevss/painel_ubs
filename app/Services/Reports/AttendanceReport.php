<?php

namespace App\Services\Reports;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Relatório de atendimentos. Trabalha só com números e horários:
 * nenhum dado do paciente sai daqui.
 */
class AttendanceReport
{
    public function __construct(
        private CarbonInterface $from,
        private CarbonInterface $to,
        private ?array $unitIds = null,
    ) {}

    private function base(): Builder
    {
        return Ticket::query()
            ->whereBetween('issued_on', [$this->from->toDateString(), $this->to->toDateString()])
            ->when($this->unitIds !== null, fn ($q) => $q->whereIn('tickets.unit_id', $this->unitIds));
    }

    private function attendedStatuses(): array
    {
        return [TicketStatus::Finished->value, TicketStatus::Forwarded->value];
    }

    /** @return array{issued:int, attended:int, absent:int, no_show_rate:float, avg_wait:?float, avg_service:?float} */
    public function summary(): array
    {
        $row = $this->base()->selectRaw("
            COUNT(*) AS issued,
            SUM(status IN ('finalizado','encaminhado')) AS attended,
            SUM(status = 'ausente') AS absent,
            AVG(CASE WHEN first_called_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, enqueued_at, first_called_at) END) AS avg_wait,
            AVG(CASE WHEN started_at IS NOT NULL AND finished_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, started_at, finished_at) END) AS avg_service
        ")->toBase()->first();

        $attended = (int) $row->attended;
        $absent = (int) $row->absent;

        return [
            'issued' => (int) $row->issued,
            'attended' => $attended,
            'absent' => $absent,
            'no_show_rate' => ($attended + $absent) > 0 ? round($absent / ($attended + $absent) * 100, 1) : 0.0,
            'avg_wait' => $row->avg_wait !== null ? round($row->avg_wait / 60, 1) : null,
            'avg_service' => $row->avg_service !== null ? round($row->avg_service / 60, 1) : null,
        ];
    }

    public function byDay(): Collection
    {
        return $this->grouped('DATE(issued_on)', 'Dia');
    }

    public function byRoom(): Collection
    {
        return $this->grouped('rooms.display_name', 'Sala', fn ($q) => $q->leftJoin('rooms', 'rooms.id', '=', 'tickets.room_id'));
    }

    public function byProfessional(): Collection
    {
        return $this->grouped('users.name', 'Profissional', fn ($q) => $q->leftJoin('users', 'users.id', '=', 'tickets.user_id'));
    }

    public function byUnit(): Collection
    {
        return $this->grouped('units.name', 'UBS', fn ($q) => $q->join('units', 'units.id', '=', 'tickets.unit_id'));
    }

    /** Horários de pico: senhas emitidas por hora do dia. */
    public function byHour(): Collection
    {
        return $this->base()
            ->selectRaw('HOUR(enqueued_at) AS hora, COUNT(*) AS total')
            ->groupBy('hora')->orderBy('hora')
            ->toBase()->get()
            ->map(fn ($r) => ['label' => sprintf('%02dh', $r->hora), 'total' => (int) $r->total]);
    }

    private function grouped(string $expr, string $label, ?callable $join = null): Collection
    {
        $q = $this->base();

        if ($join) {
            $join($q);
        }

        return $q->selectRaw("
                COALESCE({$expr}, '—') AS label,
                SUM(tickets.status IN ('finalizado','encaminhado')) AS attended,
                SUM(tickets.status = 'ausente') AS absent,
                AVG(CASE WHEN tickets.first_called_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, tickets.enqueued_at, tickets.first_called_at) END) AS avg_wait,
                AVG(CASE WHEN tickets.started_at IS NOT NULL AND tickets.finished_at IS NOT NULL THEN TIMESTAMPDIFF(SECOND, tickets.started_at, tickets.finished_at) END) AS avg_service
            ")
            ->whereNotNull('tickets.first_called_at')
            ->groupBy('label')->orderBy('label')
            ->toBase()->get()
            ->map(fn ($r) => [
                'label' => $r->label,
                'attended' => (int) $r->attended,
                'absent' => (int) $r->absent,
                'avg_wait' => $r->avg_wait !== null ? round($r->avg_wait / 60, 1) : null,
                'avg_service' => $r->avg_service !== null ? round($r->avg_service / 60, 1) : null,
            ]);
    }
}
