<?php

namespace App\Filament\Widgets;

use App\Enums\TicketStatus;
use App\Models\Device;
use App\Models\Ticket;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Resumo do dia nas UBS que o usuário enxerga. */
class TodayOverview extends StatsOverviewWidget
{
    protected ?string $pollingInterval = '15s';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    protected function getColumns(): int
    {
        return 4;
    }

    protected function getStats(): array
    {
        $user = auth()->user();
        $tickets = Ticket::query()->visibleTo($user)->today();

        $waiting = (clone $tickets)->where('status', TicketStatus::Waiting)->count();
        $attended = (clone $tickets)->whereIn('status', [TicketStatus::Finished, TicketStatus::Forwarded])->count();
        $absent = (clone $tickets)->where('status', TicketStatus::Absent)->count();
        $avgWait = (clone $tickets)->whereNotNull('first_called_at')
            ->selectRaw('AVG(TIMESTAMPDIFF(SECOND, enqueued_at, first_called_at)) AS s')->value('s');

        // Senhas por hora hoje (linha de tendência dos cartões).
        $perHour = (clone $tickets)->selectRaw('HOUR(enqueued_at) h, COUNT(*) c')->groupBy('h')->pluck('c', 'h');
        $trend = collect(range(7, (int) now()->format('G')))->map(fn ($h) => (int) ($perHour[$h] ?? 0))->values()->all() ?: [0];

        $devices = Device::query()->visibleTo($user)->whereNull('revoked_at')->get();
        $online = $devices->filter->isOnline()->count();
        $noShow = ($attended + $absent) > 0 ? round($absent / ($attended + $absent) * 100) : 0;

        return [
            Stat::make('Aguardando agora', $waiting)
                ->icon(Heroicon::OutlinedUserGroup)
                ->description('pacientes na fila')
                ->chart($trend)
                ->color('primary'),
            Stat::make('Atendidos hoje', $attended)
                ->icon(Heroicon::OutlinedCheckBadge)
                ->description("{$absent} não compareceram ({$noShow}%)")
                ->descriptionIcon($absent > 0 ? Heroicon::ArrowTrendingDown : Heroicon::CheckCircle)
                ->color('success'),
            Stat::make('Espera média hoje', $avgWait ? round($avgWait / 60).' min' : '—')
                ->icon(Heroicon::OutlinedClock)
                ->description('da chegada à primeira chamada')
                ->color($avgWait && $avgWait > 1800 ? 'danger' : 'gray'),
            Stat::make('TVs online', "{$online} de {$devices->count()}")
                ->icon(Heroicon::OutlinedTv)
                ->description($online < $devices->count() ? 'Há TV sem conexão' : 'Todas conectadas')
                ->descriptionIcon($online < $devices->count() ? Heroicon::ExclamationTriangle : Heroicon::Signal)
                ->color($online < $devices->count() ? 'danger' : 'success'),
        ];
    }
}
