<?php

namespace App\Filament\Widgets;

use App\Models\Ticket;
use Filament\Widgets\ChartWidget;

/** Movimento do dia: senhas emitidas e chamadas por hora. */
class CallsPerHourChart extends ChartWidget
{
    protected ?string $heading = 'Movimento de hoje';

    protected ?string $description = 'Senhas emitidas e primeiras chamadas por hora';

    protected ?string $pollingInterval = '60s';

    protected ?string $maxHeight = '280px';

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = ['default' => 'full', 'xl' => 3];

    protected function getType(): string
    {
        return 'line';
    }

    protected function getData(): array
    {
        $tickets = Ticket::query()->visibleTo(auth()->user())->today();

        $issued = (clone $tickets)->selectRaw('HOUR(enqueued_at) h, COUNT(*) c')->groupBy('h')->pluck('c', 'h');
        $called = (clone $tickets)->whereNotNull('first_called_at')->selectRaw('HOUR(first_called_at) h, COUNT(*) c')->groupBy('h')->pluck('c', 'h');

        // Horário comercial, estendido se houve movimento fora dele.
        $active = $issued->keys()->merge($called->keys());
        $hours = range(min(6, $active->min() ?? 6), max(19, $active->max() ?? 19));

        return [
            'datasets' => [
                [
                    'label' => 'Senhas emitidas',
                    'data' => array_map(fn ($h) => (int) ($issued[$h] ?? 0), $hours),
                    'borderColor' => '#1b78c2',
                    'backgroundColor' => 'rgba(27,120,194,.12)',
                    'fill' => true,
                    'tension' => .3, 'cubicInterpolationMode' => 'monotone',
                    'pointRadius' => 0,
                ],
                [
                    'label' => 'Chamados',
                    'data' => array_map(fn ($h) => (int) ($called[$h] ?? 0), $hours),
                    'borderColor' => '#12b8e6',
                    'borderDash' => [6, 4],
                    'fill' => false,
                    'tension' => .3, 'cubicInterpolationMode' => 'monotone',
                    'pointRadius' => 0,
                ],
            ],
            'labels' => array_map(fn ($h) => sprintf('%02dh', $h), $hours),
        ];
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['position' => 'bottom', 'labels' => ['usePointStyle' => true, 'boxWidth' => 8]]],
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'grid' => ['color' => 'rgba(148,163,184,.15)']],
                'x' => ['grid' => ['display' => false]],
            ],
            'interaction' => ['intersect' => false, 'mode' => 'index'],
        ];
    }
}
