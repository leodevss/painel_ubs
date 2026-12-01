@php
    use App\Enums\TicketStatus;
    $s = $this->stats;
    $prioStyle = [
        'nenhuma' => ['dot' => 'bg-slate-400', 'short' => 'Sem prioridade'],
        'idoso_60' => ['dot' => 'bg-amber-500', 'short' => 'Idoso 60+'],
        'idoso_80' => ['dot' => 'bg-orange-600', 'short' => 'Idoso 80+'],
        'gestante' => ['dot' => 'bg-pink-500', 'short' => 'Gestante'],
        'pcd' => ['dot' => 'bg-violet-500', 'short' => 'PcD'],
        'lactante' => ['dot' => 'bg-rose-400', 'short' => 'Lactante'],
        'crianca_colo' => ['dot' => 'bg-sky-500', 'short' => 'Criança de colo'],
    ];
@endphp

<div class="space-y-6">
    {{-- Cabeçalho --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Recepção</h1>
            <p class="mt-1 text-sm text-slate-500">Registre a chegada do paciente e gere a senha. A fila atualiza sozinha.</p>
        </div>
        @if ($this->units->count() > 1)
            <label class="flex items-center gap-2 text-sm font-medium text-slate-600">
                <x-heroicon-o-building-office-2 class="size-5 text-slate-400" />
                <select wire:model.live="unitId" class="input w-auto py-2 pr-9">
                    @foreach ($this->units as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
            </label>
        @endif
    </div>

    {{-- Indicadores --}}
    <div class="grid grid-cols-2 gap-4 xl:grid-cols-4" wire:poll.5s.visible>
        @foreach ([
            ['Aguardando', $s['waiting'], 'heroicon-o-user-group', 'text-brand-600 bg-brand-50 ring-brand-500/15', 'na fila agora'],
            ['Em atendimento', $s['in_service'], 'heroicon-o-megaphone', 'text-amber-600 bg-amber-50 ring-amber-500/15', 'chamados ou em consulta'],
            ['Atendidos hoje', $s['attended'], 'heroicon-o-check-badge', 'text-emerald-600 bg-emerald-50 ring-emerald-500/15', $s['absent'].' não compareceram'],
            ['Espera média', $s['avg_wait'] !== null ? $s['avg_wait'].' min' : '—', 'heroicon-o-clock', 'text-violet-600 bg-violet-50 ring-violet-500/15', 'da chegada à 1ª chamada'],
        ] as [$label, $value, $icon, $tone, $hint])
            <div class="card flex flex-col gap-3 p-4 sm:flex-row sm:items-start sm:gap-4 sm:p-5">
                <span class="grid size-9 shrink-0 place-items-center rounded-xl ring-1 sm:size-11 {{ $tone }}">
                    <x-dynamic-component :component="$icon" class="size-5 sm:size-6" />
                </span>
                <div class="min-w-0">
                    <p class="text-[13px] font-medium text-slate-500">{{ $label }}</p>
                    <p class="tabular mt-0.5 font-display text-2xl font-extrabold tracking-tight text-slate-900">{{ $value }}</p>
                    <p class="mt-0.5 hidden truncate text-xs text-slate-400 sm:block">{{ $hint }}</p>
                </div>
            </div>
        @endforeach
    </div>

    <div class="grid items-start gap-6 xl:grid-cols-[minmax(0,460px)_1fr]">
        {{-- Nova chegada --}}
        <section class="card xl:sticky xl:top-24">
            <div class="card-header">
                <div class="flex items-center gap-3">
                    <span class="grid size-9 place-items-center rounded-lg bg-brand-500 text-white"><x-heroicon-o-user-plus class="size-5" /></span>
                    <div>
                        <h2 class="card-title">Nova chegada</h2>
                        <p class="text-xs text-slate-500">{{ $this->unit->name }}</p>
                    </div>
                </div>
            </div>

            <form wire:submit="issue" class="divide-y divide-slate-100">
                {{-- Paciente --}}
                <div class="space-y-4 p-5">
                    <div>
                        <label for="patient-name" class="label">Nome do paciente</label>
                        <div class="relative">
                            <x-heroicon-o-user class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                            <input id="patient-name" wire:model="name" class="input pl-11" autocomplete="off" autofocus placeholder="Nome completo do paciente">
                        </div>
                        @error('name') <p class="error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                        <p class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                            <x-heroicon-m-eye class="size-3.5" /> Na TV aparece só o primeiro nome e a inicial do sobrenome.
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="doc" class="label">CPF ou CNS <span class="font-normal text-slate-400">· opcional</span></label>
                            <input id="doc" wire:model="document" class="input tabular" inputmode="numeric" autocomplete="off" placeholder="000.000.000-00">
                            @error('document') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            @if ($showSocial || $socialName)
                                <label for="social" class="label">Nome social</label>
                                <input id="social" wire:model="socialName" class="input" autocomplete="off" placeholder="Como prefere ser chamado(a)">
                            @else
                                <span class="label">Nome social</span>
                                <button type="button" wire:click="$set('showSocial', true)" class="btn-secondary w-full justify-start text-slate-500">
                                    <x-heroicon-m-plus class="size-4" /> Adicionar
                                </button>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Prioridade --}}
                <div class="p-5">
                    <span class="label">Prioridade legal</span>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($priorities as $p)
                            @php $on = $priority === $p->value; @endphp
                            <label @class([
                                'inline-flex cursor-pointer items-center gap-2 rounded-full border px-3.5 py-2 text-[13px] font-semibold transition',
                                'border-brand-500 bg-brand-500 text-white shadow-sm shadow-brand-600/30' => $on,
                                'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:bg-slate-50' => ! $on,
                            ])>
                                <input type="radio" wire:model.live="priority" value="{{ $p->value }}" class="sr-only">
                                <span @class(['size-2 rounded-full', $prioStyle[$p->value]['dot'], 'ring-2 ring-white/70' => $on])></span>
                                {{ $prioStyle[$p->value]['short'] }}
                            </label>
                        @endforeach
                    </div>
                </div>

                {{-- Encaminhamento --}}
                <div class="space-y-4 p-5">
                    <div>
                        <span class="label">Fila</span>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach ($this->queues as $q)
                                @php $on = (int) $queueId === $q->id; @endphp
                                <label @class([
                                    'relative flex cursor-pointer items-center gap-3 rounded-xl border p-3 transition',
                                    'border-brand-500 bg-brand-50/60 ring-1 ring-brand-500' => $on,
                                    'border-slate-200 hover:border-slate-300 hover:bg-slate-50' => ! $on,
                                ])>
                                    <input type="radio" wire:model.live="queueId" value="{{ $q->id }}" class="sr-only">
                                    <span @class(['grid size-9 shrink-0 place-items-center rounded-lg font-display text-xs font-extrabold', 'bg-brand-500 text-white' => $on, 'bg-slate-100 text-slate-600' => ! $on])>{{ $q->prefix }}</span>
                                    <span class="min-w-0 leading-tight">
                                        <span class="block truncate text-sm font-semibold text-slate-900">{{ $q->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ $this->queueCounts[$q->id] ?? 0 }} aguardando</span>
                                    </span>
                                    @if ($on) <x-heroicon-s-check-circle class="absolute top-2 right-2 size-4 text-brand-500" /> @endif
                                </label>
                            @endforeach
                        </div>
                        @error('queueId') <p class="error">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="room" class="label">Sala de destino <span class="font-normal text-slate-400">· opcional</span></label>
                        <select id="room" wire:model="targetRoomId" class="input">
                            <option value="">Qualquer sala que atenda a fila</option>
                            @foreach ($this->rooms as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-slate-50/60 p-3.5 transition hover:bg-slate-50">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-white text-slate-500 ring-1 ring-slate-200"><x-heroicon-o-lock-closed class="size-5" /></span>
                        <span class="min-w-0 flex-1 leading-tight">
                            <span class="block text-sm font-semibold text-slate-900">Chamar só pela senha</span>
                            <span class="block text-xs text-slate-500">Quando o paciente pedir para não ter o nome na TV.</span>
                        </span>
                        <input type="checkbox" wire:model="onlyTicket" class="peer sr-only">
                        <span class="relative h-6 w-11 shrink-0 rounded-full bg-slate-300 transition peer-checked:bg-brand-500 after:absolute after:top-0.5 after:left-0.5 after:size-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>
                    </label>
                </div>

                {{-- Ação --}}
                <div class="flex items-center gap-3 rounded-b-2xl bg-slate-50/80 p-5">
                    <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-600">
                        <input type="checkbox" wire:model.live="printAfter" class="size-4 rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                        <x-heroicon-o-printer class="size-4" /> Imprimir
                    </label>
                    <button class="btn-primary ml-auto px-6 py-3 text-[15px]" wire:loading.attr="disabled" wire:target="issue">
                        <x-heroicon-o-ticket class="size-5" wire:loading.remove wire:target="issue" />
                        <svg wire:loading wire:target="issue" class="size-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                        Gerar senha
                    </button>
                </div>
            </form>
        </section>

        <div class="min-w-0 space-y-6">
            {{-- Senha gerada --}}
            @if ($this->lastTicket)
                @php $lt = $this->lastTicket; @endphp
                <div wire:key="last-{{ $lt->id }}" class="animate-slide-in relative overflow-hidden rounded-2xl bg-ink-900 text-white shadow-lift">
                    <div class="absolute inset-0 bg-[radial-gradient(500px_200px_at_100%_0%,rgba(18,184,230,.25),transparent_70%)]"></div>
                    <div class="relative flex flex-wrap items-center gap-6 p-6">
                        <div class="flex items-center gap-5">
                            <span class="grid size-12 place-items-center rounded-full bg-emerald-500/15 text-emerald-400 ring-1 ring-emerald-400/30"><x-heroicon-s-check class="size-6" /></span>
                            <div>
                                <p class="text-xs font-semibold tracking-[.16em] text-cyan uppercase">Senha gerada</p>
                                <p class="tabular font-display text-5xl font-extrabold tracking-tight">{{ $lt->code }}</p>
                            </div>
                        </div>
                        <div class="hidden h-14 border-l border-dashed border-white/20 sm:block"></div>
                        <dl class="grid grid-cols-2 gap-x-8 gap-y-1 text-sm">
                            <dt class="text-slate-400">Fila</dt><dd class="font-semibold">{{ $lt->queue->name }}</dd>
                            <dt class="text-slate-400">Posição</dt><dd class="font-semibold">{{ $this->lastTicketPosition ? $this->lastTicketPosition.'º da fila' : '—' }}</dd>
                        </dl>
                        <a href="{{ route('reception.print', $lt) }}" onclick="window.open(this.href,'senha','width=380,height=560');return false"
                           class="btn ml-auto border border-white/15 bg-white/10 text-white hover:bg-white/15">
                            <x-heroicon-o-printer class="size-5" /> Imprimir senha
                        </a>
                    </div>
                </div>
            @endif

            {{-- Fila --}}
            <section class="card overflow-hidden" wire:poll.4s.visible>
                <div class="card-header flex-wrap">
                    <div class="flex items-center gap-3">
                        <h2 class="card-title">Fila de hoje</h2>
                        <span class="badge bg-slate-50 text-slate-600 ring-slate-200">{{ $this->tickets->count() }} {{ $this->tickets->count() === 1 ? 'pessoa' : 'pessoas' }}</span>
                    </div>
                    <nav class="flex gap-1 overflow-x-auto rounded-xl bg-slate-100 p-1 text-[13px] font-semibold">
                        @php
                            $tabs = collect([['todos', 'Todas', array_sum($this->queueCounts)]])
                                ->merge($this->queues->map(fn ($q) => [(string) $q->id, $q->name, $this->queueCounts[$q->id] ?? 0]));
                        @endphp
                        @foreach ($tabs as [$key, $label, $count])
                            <button type="button" wire:click="$set('filter', '{{ $key }}')"
                                    @class(['flex items-center gap-1.5 rounded-lg px-3 py-1.5 whitespace-nowrap transition', 'bg-white text-slate-900 shadow-sm' => $filter === $key, 'text-slate-500 hover:text-slate-800' => $filter !== $key])>
                                {{ $label }}
                                <span @class(['tabular rounded-md px-1.5 text-[11px]', 'bg-brand-500 text-white' => $filter === $key, 'bg-slate-200 text-slate-600' => $filter !== $key])>{{ $count }}</span>
                            </button>
                        @endforeach
                    </nav>
                </div>

                @if ($this->tickets->isEmpty())
                    <div class="flex flex-col items-center px-6 py-16 text-center">
                        <span class="grid size-14 place-items-center rounded-2xl bg-slate-100 text-slate-400"><x-heroicon-o-inbox class="size-7" /></span>
                        <p class="mt-4 font-display font-bold text-slate-900">Fila vazia</p>
                        <p class="mt-1 max-w-xs text-sm text-slate-500">Os pacientes cadastrados aparecem aqui, na ordem em que serão chamados.</p>
                    </div>
                @else
                    <div class="hidden grid-cols-[88px_1fr_88px_132px_32px] gap-4 border-b border-slate-100 bg-slate-50/70 px-5 py-2.5 text-[11px] font-semibold tracking-wider text-slate-500 uppercase sm:grid">
                        <span>Senha</span><span>Paciente</span><span>Espera</span><span>Situação</span><span></span>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($this->tickets as $t)
                            @php
                                $mins = $t->waitingMinutes();
                                $waitTone = $mins < 15 ? 'text-emerald-700 bg-emerald-50 ring-emerald-600/15' : ($mins < 30 ? 'text-amber-700 bg-amber-50 ring-amber-600/20' : 'text-red-700 bg-red-50 ring-red-600/15');
                                $prio = $t->visit->priority->value;
                                $room = $t->room ?? $t->targetRoom;
                            @endphp
                            <li wire:key="t-{{ $t->id }}" class="group grid grid-cols-[76px_1fr_auto] items-center gap-x-4 gap-y-2 px-5 py-3.5 transition hover:bg-slate-50/70 sm:grid-cols-[88px_1fr_88px_132px_32px]">
                                <span @class([
                                    'tabular inline-flex justify-center rounded-lg px-2 py-1.5 font-display text-[15px] font-extrabold',
                                    'bg-amber-50 text-amber-700 ring-1 ring-amber-500/25' => $t->priority_rank > 0,
                                    'bg-slate-100 text-slate-800' => $t->priority_rank === 0,
                                ])>{{ $t->code }}</span>

                                <div class="min-w-0">
                                    <div class="truncate font-semibold text-slate-900">{{ $t->visit->callingName() }}</div>
                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs text-slate-500">
                                        <span>{{ $t->queue->name }}@if ($room) · {{ $room->display_name }}@endif</span>
                                        @if ($t->visit->priority->isPreferential())
                                            <span class="inline-flex items-center gap-1 font-medium text-slate-600"><span class="size-1.5 rounded-full {{ $prioStyle[$prio]['dot'] }}"></span>{{ $prioStyle[$prio]['short'] }}</span>
                                        @endif
                                        @if ($t->visit->only_ticket)
                                            <span class="inline-flex items-center gap-1 font-medium text-slate-600"><x-heroicon-m-lock-closed class="size-3" />só senha</span>
                                        @endif
                                    </div>
                                </div>

                                <span class="badge tabular justify-self-end sm:justify-self-start {{ $waitTone }}">{{ $mins }} min</span>

                                <span class="col-start-2 sm:col-start-auto">
                                    @if ($t->status === TicketStatus::Waiting)
                                        <span class="badge bg-slate-50 text-slate-600 ring-slate-500/15"><span class="size-1.5 rounded-full bg-slate-400"></span>Aguardando</span>
                                    @elseif ($t->status === TicketStatus::Called)
                                        <span class="badge bg-amber-50 text-amber-700 ring-amber-600/20"><span class="size-1.5 animate-pulse rounded-full bg-amber-500"></span>Chamado</span>
                                    @else
                                        <span class="badge bg-sky-50 text-sky-700 ring-sky-600/20"><span class="size-1.5 rounded-full bg-sky-500"></span>Em atendimento</span>
                                    @endif
                                </span>

                                <span class="justify-self-end">
                                    @if ($t->status === TicketStatus::Waiting)
                                        <button wire:click="cancel({{ $t->id }})" wire:confirm="Retirar a senha {{ $t->code }} da fila?"
                                                class="grid size-8 place-items-center rounded-lg text-slate-400 transition hover:bg-red-50 hover:text-red-600 sm:opacity-0 sm:group-hover:opacity-100 sm:focus:opacity-100"
                                                title="Retirar da fila" aria-label="Retirar {{ $t->code }} da fila">
                                            <x-heroicon-o-x-mark class="size-5" />
                                        </button>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</div>
