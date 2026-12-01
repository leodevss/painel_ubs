<?php

namespace App\Filament\Pages;

use App\Enums\Role;
use App\Models\Unit;
use App\Services\Reports\AttendanceReport;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/** Relatórios para gestão e prestação de contas. Só números: nenhum dado de paciente. */
class Reports extends Page
{
    protected string $view = 'filament.pages.reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Relatórios';

    protected static ?string $navigationLabel = 'Atendimentos';

    protected static ?string $title = 'Relatório de atendimentos';

    public string $from = '';

    public string $to = '';

    public ?string $unitId = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRoleIn(Role::SuperAdmin, Role::Manager, Role::Coordinator) ?? false;
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->to = now()->toDateString();
        $this->unitId = auth()->user()->unit_id ? (string) auth()->user()->unit_id : null;
    }

    public function units(): Collection
    {
        return Unit::query()->visibleTo(auth()->user())->orderBy('name')->pluck('name', 'id');
    }

    public function report(): AttendanceReport
    {
        $from = Carbon::parse($this->from ?: now()->startOfMonth());
        $to = Carbon::parse($this->to ?: now());

        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        $allowed = $this->units()->keys()->all();
        $unitIds = $this->unitId && in_array((int) $this->unitId, $allowed, true) ? [(int) $this->unitId] : $allowed;

        return new AttendanceReport($from, $to->min(now()), $unitIds);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('csv')
                ->label('Exportar Excel (CSV)')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => $this->exportCsv()),
            Action::make('print')
                ->label('Imprimir / PDF')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->alpineClickHandler('window.print()'),
        ];
    }

    public function exportCsv(): StreamedResponse
    {
        $report = $this->report();
        $summary = $report->summary();

        activity('relatorio')->causedBy(auth()->user())
            ->withProperties(['periodo' => "{$this->from} a {$this->to}", 'unidade' => $this->unitId ?? 'todas'])
            ->log('exportou relatório de atendimentos');

        return response()->streamDownload(function () use ($report, $summary) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM: acentos certos no Excel
            $row = fn (array $r) => fputcsv($out, $r, ';');

            $row(['Relatório de atendimentos', "{$this->from} a {$this->to}"]);
            $row([]);
            $row(['Senhas emitidas', $summary['issued']]);
            $row(['Atendidos', $summary['attended']]);
            $row(['Não compareceram', $summary['absent']]);
            $row(['Taxa de não comparecimento (%)', $summary['no_show_rate']]);
            $row(['Espera média (min)', $summary['avg_wait']]);
            $row(['Atendimento médio (min)', $summary['avg_service']]);

            foreach (['Por dia' => $report->byDay(), 'Por UBS' => $report->byUnit(), 'Por sala' => $report->byRoom(), 'Por profissional' => $report->byProfessional()] as $title => $rows) {
                $row([]);
                $row([$title, 'Atendidos', 'Não compareceram', 'Espera média (min)', 'Atendimento médio (min)']);
                foreach ($rows as $r) {
                    $row([$r['label'], $r['attended'], $r['absent'], $r['avg_wait'], $r['avg_service']]);
                }
            }

            $row([]);
            $row(['Hora', 'Senhas emitidas']);
            foreach ($report->byHour() as $r) {
                $row([$r['label'], $r['total']]);
            }

            fclose($out);
        }, 'atendimentos-'.$this->from.'-a-'.$this->to.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
