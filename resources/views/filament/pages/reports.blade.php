<x-filament-panels::page>
    @php
        $report = $this->report();
        $s = $report->summary();
        $hours = $report->byHour();
        $maxHour = max(1, $hours->max('total') ?? 1);
        $fmt = fn ($v) => $v === null ? '—' : number_format($v, 1, ',', '.');
    @endphp

    <style>
        .rp-filters { display: flex; flex-wrap: wrap; gap: 12px; align-items: end; }
        .rp-filters label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 4px; }
        .rp-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; }
        .rp-kpi { border-radius: 16px; padding: 18px; background: #fff; border: 1px solid rgb(226 232 240 / .8); box-shadow: 0 1px 2px rgb(15 23 42 / .04), 0 4px 16px -6px rgb(15 23 42 / .08); position: relative; overflow: hidden; }
        .rp-kpi::before { content: ''; position: absolute; inset: 0 0 auto 0; height: 4px; background: linear-gradient(90deg, #1b78c2, #12b8e6); }
        .rp-kpi small { display: block; font-size: 13px; opacity: .75; }
        .rp-kpi b { font-family: 'Plus Jakarta Sans', sans-serif; font-size: 30px; font-weight: 800; letter-spacing: -.02em; }
        .rp-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(440px, 1fr)); gap: 16px; }
        .rp-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .rp-table th { text-align: left; font-size: 12px; opacity: .7; padding: 6px 8px; border-bottom: 1px solid rgba(127,127,127,.25); }
        .rp-table td { padding: 10px 8px; border-bottom: 1px solid rgba(127,127,127,.12); }
        .rp-table td:first-child { white-space: nowrap; font-weight: 600; }
        .rp-table th { white-space: nowrap; }
        .rp-table td.n, .rp-table th.n { text-align: right; font-variant-numeric: tabular-nums; }
        .rp-bars { display: flex; align-items: flex-end; gap: 6px; height: 160px; }
        .rp-bars div { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: flex-end; height: 100%; font-size: 11px; }
        .rp-bars i { display: block; width: 100%; max-width: 56px; background: linear-gradient(180deg, #12b8e6, #1b78c2); border-radius: 6px 6px 0 0; min-height: 2px; }
        .rp-bars span { color: #64748b; font-weight: 600; }
        @media print { .fi-sidebar, .fi-topbar, .fi-header-actions, .rp-filters { display: none !important; } }
    </style>

    <x-filament::section>
        <div class="rp-filters">
            <div>
                <label for="rp-from">De</label>
                <x-filament::input.wrapper><x-filament::input id="rp-from" type="date" wire:model.live="from" /></x-filament::input.wrapper>
            </div>
            <div>
                <label for="rp-to">Até</label>
                <x-filament::input.wrapper><x-filament::input id="rp-to" type="date" wire:model.live="to" /></x-filament::input.wrapper>
            </div>
            <div style="min-width:220px">
                <label for="rp-unit">UBS</label>
                <x-filament::input.wrapper>
                    <x-filament::input.select id="rp-unit" wire:model.live="unitId">
                        @if ($this->units()->count() > 1) <option value="">Todas</option> @endif
                        @foreach ($this->units() as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            </div>
        </div>
    </x-filament::section>

    <div class="rp-kpis">
        <div class="rp-kpi"><small>Senhas emitidas</small><b>{{ $s['issued'] }}</b></div>
        <div class="rp-kpi"><small>Atendidos</small><b>{{ $s['attended'] }}</b></div>
        <div class="rp-kpi"><small>Não compareceram</small><b>{{ $s['absent'] }}</b> <small>{{ $fmt($s['no_show_rate']) }}%</small></div>
        <div class="rp-kpi"><small>Espera média</small><b>{{ $fmt($s['avg_wait']) }}</b> <small>minutos</small></div>
        <div class="rp-kpi"><small>Atendimento médio</small><b>{{ $fmt($s['avg_service']) }}</b> <small>minutos</small></div>
    </div>

    <x-filament::section heading="Horários de pico" description="Senhas emitidas por hora do dia">
        @if ($hours->isEmpty())
            <p style="opacity:.7">Sem dados no período.</p>
        @else
            <div class="rp-bars" role="img" aria-label="Senhas por hora">
                @foreach ($hours as $h)
                    <div title="{{ $h['label'] }}: {{ $h['total'] }}">
                        <span>{{ $h['total'] }}</span>
                        <i style="height: {{ round($h['total'] / $maxHour * 100) }}%"></i>
                        <span>{{ $h['label'] }}</span>
                    </div>
                @endforeach
            </div>
        @endif
    </x-filament::section>

    <div class="rp-grid">
        @foreach (['Por dia' => $report->byDay(), 'Por sala' => $report->byRoom(), 'Por profissional' => $report->byProfessional(), 'Por UBS' => $report->byUnit()] as $title => $rows)
            @continue($title === 'Por UBS' && $this->units()->count() < 2)
            <x-filament::section :heading="$title" description="Tempos em minutos">
                <table class="rp-table">
                    <thead><tr><th></th><th class="n">Atendidos</th><th class="n">Ausentes</th><th class="n">Espera</th><th class="n">Atend.</th></tr></thead>
                    <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td>{{ $title === 'Por dia' ? \Carbon\Carbon::parse($r['label'])->format('d/m') : $r['label'] }}</td>
                            <td class="n">{{ $r['attended'] }}</td>
                            <td class="n">{{ $r['absent'] }}</td>
                            <td class="n">{{ $fmt($r['avg_wait']) }}</td>
                            <td class="n">{{ $fmt($r['avg_service']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" style="opacity:.7">Sem dados no período.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </x-filament::section>
        @endforeach
    </div>
</x-filament-panels::page>
