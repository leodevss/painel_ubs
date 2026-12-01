@php
    use App\Enums\TicketStatus;
    $limit = auth()->user()->unit->recall_limit;
@endphp

<div>
@if ($configuring)
    {{-- Configuração da estação --}}
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 text-center">
            <span class="mx-auto grid size-14 place-items-center rounded-2xl bg-brand-500 text-white shadow-lg shadow-brand-500/30"><x-heroicon-o-map-pin class="size-7" /></span>
            <h1 class="mt-4 font-display text-2xl font-extrabold tracking-tight">Onde você está atendendo?</h1>
            <p class="mt-1 text-sm text-slate-500">Escolha uma vez. Fica salvo até você sair do sistema.</p>
        </div>

        <form wire:submit="saveSetup" class="card divide-y divide-slate-100">
            <div class="p-6">
                <span class="label">Sua sala</span>
                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($this->rooms as $r)
                        @php $on = (int) $roomId === $r->id; @endphp
                        <label @class([
                            'relative flex cursor-pointer flex-col items-center gap-2 rounded-xl border p-4 text-center transition',
                            'border-brand-500 bg-brand-50/60 ring-1 ring-brand-500' => $on,
                            'border-slate-200 hover:border-slate-300 hover:bg-slate-50' => ! $on,
                        ])>
                            <input type="radio" wire:model.live="roomId" value="{{ $r->id }}" class="sr-only">
                            <x-heroicon-o-home-modern @class(['size-6', 'text-brand-500' => $on, 'text-slate-400' => ! $on]) />
                            <span class="font-display text-sm font-bold">{{ $r->display_name }}</span>
                            @if ($on) <x-heroicon-s-check-circle class="absolute top-2 right-2 size-4 text-brand-500" /> @endif
                        </label>
                    @endforeach
                </div>
                @error('roomId') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="p-6">
                <span class="label">Filas que você atende</span>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($this->queues as $q)
                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 p-3 transition hover:bg-slate-50 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50/50">
                            <input type="checkbox" wire:model="queueIds" value="{{ $q->id }}" class="size-4 rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                            <span class="flex-1 text-sm font-semibold">{{ $q->name }}</span>
                            <span class="tabular rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-bold text-slate-500">{{ $q->prefix }} · {{ $q->priority_prefix }}</span>
                        </label>
                    @endforeach
                </div>
                @error('queueIds') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div class="flex justify-end rounded-b-2xl bg-slate-50/80 p-5">
                <button class="btn-primary px-6 py-3">Começar atendimento <x-heroicon-m-arrow-right class="size-4" /></button>
            </div>
        </form>
    </div>
@else
    <div class="space-y-6" wire:poll.5s.visible
         x-data
         @keydown.window.space="if (!['INPUT','TEXTAREA','SELECT','BUTTON'].includes($event.target.tagName)) { $event.preventDefault(); $wire.callNext() }">

        {{-- Cabeçalho --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Atendimento</h1>
                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-brand-500 px-2.5 py-1 font-semibold text-white"><x-heroicon-m-map-pin class="size-4" />{{ $this->room?->display_name }}</span>
                    @foreach ($this->queues->whereIn('id', $queueIds) as $q)
                        <span class="rounded-lg bg-white px-2.5 py-1 font-medium text-slate-600 ring-1 ring-slate-200">{{ $q->name }}</span>
                    @endforeach
                </div>
            </div>
            <div class="flex items-center gap-3">
                <div class="card flex items-center gap-3 px-4 py-2.5">
                    <x-heroicon-o-check-badge class="size-6 text-emerald-500" />
                    <div class="leading-tight">
                        <div class="tabular font-display text-lg font-extrabold">{{ $this->attendedToday }}</div>
                        <div class="text-[11px] text-slate-500">atendidos por você hoje</div>
                    </div>
                </div>
                <button wire:click="$set('configuring', true)" class="btn-secondary"><x-heroicon-o-adjustments-horizontal class="size-5" />Trocar sala</button>
            </div>
        </div>

        <div class="grid items-start gap-6 xl:grid-cols-[1fr_380px]">
            <div class="space-y-4">
                {{-- Paciente atual --}}
                @if ($t = $this->current)
                    @php
                        $steps = [['Chamado', TicketStatus::Called], ['Em atendimento', TicketStatus::InService], ['Finalizado', TicketStatus::Finished]];
                        $stepIndex = $t->status === TicketStatus::Called ? 0 : 1;
                        $since = ($t->status === TicketStatus::InService ? $t->started_at : $t->called_at)?->getTimestampMs();
                    @endphp
                    <section wire:key="cur-{{ $t->id }}-{{ $t->status->value }}" class="animate-slide-in overflow-hidden rounded-2xl bg-white shadow-card ring-1 ring-slate-200/80">
                        <div class="relative overflow-hidden bg-ink-900 p-6 text-white sm:p-8">
                            <div class="absolute inset-0 bg-[radial-gradient(600px_260px_at_90%_-10%,rgba(27,120,194,.5),transparent_65%)]"></div>
                            <div class="relative">
                                {{-- Etapas --}}
                                <ol class="flex items-center gap-2 text-xs font-semibold">
                                    @foreach ($steps as $i => [$label])
                                        <li class="flex items-center gap-2">
                                            <span @class([
                                                'grid size-6 place-items-center rounded-full text-[11px]',
                                                'bg-cyan text-ink-900' => $i < $stepIndex,
                                                'bg-white text-ink-900 animate-ring-pulse' => $i === $stepIndex,
                                                'bg-white/10 text-slate-400' => $i > $stepIndex,
                                            ])>
                                                @if ($i < $stepIndex) <x-heroicon-m-check class="size-3.5" /> @else {{ $i + 1 }} @endif
                                            </span>
                                            <span @class(['hidden sm:inline', 'text-white' => $i <= $stepIndex, 'text-slate-500' => $i > $stepIndex])>{{ $label }}</span>
                                            @if (! $loop->last) <span class="h-px w-6 bg-white/20 sm:w-10"></span> @endif
                                        </li>
                                    @endforeach
                                </ol>

                                <div class="mt-8 flex flex-wrap items-end justify-between gap-6">
                                    <div class="min-w-0">
                                        <p class="tabular font-display text-6xl leading-none font-extrabold tracking-tight sm:text-7xl">{{ $t->code }}</p>
                                        <p class="mt-3 truncate text-xl font-semibold text-slate-200">{{ $t->visit->callingName() }}</p>
                                        <div class="mt-3 flex flex-wrap gap-2 text-xs font-semibold">
                                            <span class="rounded-md bg-white/10 px-2 py-1 text-slate-200">{{ $t->queue->name }}</span>
                                            @if ($t->visit->priority->isPreferential())
                                                <span class="rounded-md bg-amber-400/15 px-2 py-1 text-amber-300 ring-1 ring-amber-400/30">{{ $t->visit->priority->getLabel() }}</span>
                                            @endif
                                            @if ($t->visit->only_ticket)
                                                <span class="inline-flex items-center gap-1 rounded-md bg-white/10 px-2 py-1 text-slate-300"><x-heroicon-m-lock-closed class="size-3" />Chamado só pela senha</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right" x-data="{ since: {{ $since ?? 'null' }}, now: Date.now() }" x-init="setInterval(() => now = Date.now(), 1000)">
                                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">{{ $t->status === TicketStatus::Called ? 'Chamado há' : 'Em atendimento há' }}</p>
                                        <p class="tabular font-display text-3xl font-bold"
                                           x-text="since ? (() => { const s = Math.max(0, Math.floor((now - since) / 1000)); return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0') })() : '--:--'"></p>
                                        @if ($t->status === TicketStatus::Called)
                                            <div class="mt-2 flex items-center justify-end gap-1.5" title="Chamadas feitas">
                                                @for ($i = 1; $i <= $limit; $i++)
                                                    <span @class(['h-1.5 w-6 rounded-full', 'bg-cyan' => $i <= $t->call_count, 'bg-white/15' => $i > $t->call_count])></span>
                                                @endfor
                                                <span class="ml-1 text-xs text-slate-400">{{ $t->call_count }}/{{ $limit }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Ações --}}
                        <div class="flex flex-wrap gap-2 p-4">
                            @if ($t->status === TicketStatus::Called)
                                <button wire:click="start" class="btn-success flex-1 py-3 sm:flex-none sm:px-6"><x-heroicon-o-user-circle class="size-5" />Paciente chegou</button>
                                <button wire:click="recall" class="btn-secondary flex-1 py-3 sm:flex-none" @disabled($t->call_count >= $limit)><x-heroicon-o-speaker-wave class="size-5" />Rechamar</button>
                                <button wire:click="absent" wire:confirm="Marcar {{ $t->code }} como não compareceu?" class="btn-danger flex-1 py-3 sm:flex-none"><x-heroicon-o-user-minus class="size-5" />Não compareceu</button>
                            @else
                                <button wire:click="finish" class="btn-success flex-1 py-3 sm:flex-none sm:px-6"><x-heroicon-o-check-circle class="size-5" />Finalizar atendimento</button>
                            @endif
                            <button wire:click="$toggle('forwarding')" @class(['btn-secondary flex-1 py-3 sm:ml-auto sm:flex-none', 'border-brand-500 text-brand-600' => $forwarding])>
                                <x-heroicon-o-arrow-uturn-right class="size-5" />Encaminhar
                            </button>
                        </div>

                        @if ($forwarding)
                            <form wire:submit="forward" class="animate-slide-in grid gap-3 border-t border-slate-100 bg-slate-50/70 p-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                <div>
                                    <label class="label" for="fq">Encaminhar para a fila</label>
                                    <select id="fq" wire:model="forwardQueueId" class="input">
                                        <option value="">Escolha…</option>
                                        @foreach ($this->queues as $q) <option value="{{ $q->id }}">{{ $q->name }}</option> @endforeach
                                    </select>
                                    @error('forwardQueueId') <p class="error">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="label" for="fr">Sala <span class="font-normal text-slate-400">· opcional</span></label>
                                    <select id="fr" wire:model="forwardRoomId" class="input">
                                        <option value="">Qualquer sala</option>
                                        @foreach ($this->rooms as $r) <option value="{{ $r->id }}">{{ $r->display_name }}</option> @endforeach
                                    </select>
                                </div>
                                <button class="btn-primary py-2.5">Confirmar</button>
                            </form>
                        @endif
                    </section>
                @else
                    <section class="card flex flex-col items-center px-6 py-14 text-center">
                        <span class="grid size-16 place-items-center rounded-2xl bg-brand-50 text-brand-500 ring-1 ring-brand-500/15"><x-heroicon-o-megaphone class="size-8" /></span>
                        <h2 class="mt-5 font-display text-xl font-bold">Pronto para o próximo paciente</h2>
                        <p class="mt-1 max-w-sm text-sm text-slate-500">
                            @if ($this->waiting->count())
                                {{ $this->waiting->count() }} {{ $this->waiting->count() === 1 ? 'pessoa aguarda' : 'pessoas aguardam' }} nas suas filas. O próximo é <b class="text-slate-700">{{ $this->waiting->first()->code }}</b>.
                            @else
                                Ninguém aguardando nas suas filas agora.
                            @endif
                        </p>
                    </section>
                @endif

                {{-- Chamar próximo --}}
                <button wire:click="callNext" wire:loading.attr="disabled" wire:target="callNext"
                        class="group relative flex w-full items-center justify-center gap-3 overflow-hidden rounded-2xl bg-gradient-to-r from-brand-600 via-brand-500 to-cyan px-6 py-6 text-white shadow-xl shadow-brand-600/30 transition hover:shadow-2xl hover:shadow-brand-600/40 active:scale-[.995] disabled:opacity-60">
                    <span class="absolute inset-0 bg-white/0 transition group-hover:bg-white/5"></span>
                    <x-heroicon-o-speaker-wave class="size-7" wire:loading.remove wire:target="callNext" />
                    <svg wire:loading wire:target="callNext" class="size-7 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span class="font-display text-2xl font-extrabold tracking-tight">Chamar próximo</span>
                    <span class="kbd hidden sm:inline">Espaço</span>
                </button>
                @if ($this->current)
                    <p class="flex items-center justify-center gap-1.5 text-center text-xs text-slate-500"><x-heroicon-m-information-circle class="size-4" />Chamar o próximo finaliza o atendimento atual.</p>
                @endif
            </div>

            {{-- Próximos --}}
            <aside class="card overflow-hidden xl:sticky xl:top-24">
                <div class="card-header">
                    <h2 class="card-title">Próximos da fila</h2>
                    <span class="badge bg-brand-50 text-brand-700 ring-brand-500/20">{{ $this->waiting->count() }}</span>
                </div>
                @forelse ($this->waiting->take(12) as $i => $w)
                    @php $mins = $w->waitingMinutes(); @endphp
                    <div wire:key="w-{{ $w->id }}" @class(['flex items-center gap-3 px-5 py-3', 'border-t border-slate-100' => ! $loop->first, 'bg-brand-50/40' => $loop->first])>
                        <span @class(['tabular grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold', 'bg-brand-500 text-white' => $loop->first, 'bg-slate-100 text-slate-500' => ! $loop->first])>{{ $i + 1 }}</span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="flex items-center gap-2">
                                <span @class(['tabular font-display font-extrabold', 'text-amber-600' => $w->priority_rank > 0, 'text-slate-900' => $w->priority_rank === 0])>{{ $w->code }}</span>
                                @if ($w->priority_rank > 0) <span class="badge bg-amber-50 text-amber-700 ring-amber-500/20">{{ $w->visit->priority->getLabel() }}</span> @endif
                            </div>
                            <div class="truncate text-xs text-slate-500">{{ $w->visit->callingName() }} · {{ $w->queue->name }}</div>
                        </div>
                        <span @class(['tabular text-xs font-semibold', 'text-emerald-600' => $mins < 15, 'text-amber-600' => $mins >= 15 && $mins < 30, 'text-red-600' => $mins >= 30])>{{ $mins }} min</span>
                    </div>
                @empty
                    <div class="px-5 py-12 text-center">
                        <x-heroicon-o-face-smile class="mx-auto size-8 text-slate-300" />
                        <p class="mt-2 text-sm text-slate-500">Fila vazia.</p>
                    </div>
                @endforelse
            </aside>
        </div>
    </div>
@endif
</div>
