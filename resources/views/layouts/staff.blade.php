<!DOCTYPE html>
<html lang="pt-BR" class="h-full bg-slate-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1b2e">
    <title>{{ $title ?? 'Painel UBS' }} · Painel UBS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
@php
    use App\Enums\Role;
    $user = auth()->user();
    $nav = collect([
        ['label' => 'Recepção', 'desc' => 'Chegada e senhas', 'route' => 'reception.desk', 'match' => 'reception.*', 'icon' => 'heroicon-o-identification',
            'show' => $user->hasRoleIn(Role::Reception, Role::Coordinator, Role::Manager, Role::SuperAdmin)],
        ['label' => 'Atendimento', 'desc' => 'Chamar pacientes', 'route' => 'professional.workstation', 'match' => 'professional.*', 'icon' => 'heroicon-o-megaphone',
            'show' => $user->hasRoleIn(Role::Professional, Role::Coordinator, Role::SuperAdmin)],
    ])->where('show', true);
    $initials = collect(explode(' ', $user->name))->filter()->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->join('');
@endphp
<body class="h-full font-sans text-slate-900" x-data="{ menu: false }">

{{-- Barra lateral --}}
<aside class="fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col bg-ink-900 transition-transform duration-300 lg:translate-x-0"
       :class="menu && 'translate-x-0'">
    <div class="flex h-16 items-center border-b border-white/5 px-6">
        <x-brand-logo dark />
    </div>

    <nav class="flex-1 space-y-8 overflow-y-auto px-4 py-6">
        <div>
            <p class="px-3 text-[11px] font-semibold tracking-[.14em] text-slate-500 uppercase">Operação</p>
            <ul class="mt-3 space-y-1">
                @foreach ($nav as $item)
                    @php($active = request()->routeIs($item['match']))
                    <li>
                        <a href="{{ route($item['route']) }}" wire:navigate
                           @class([
                               'group flex items-center gap-3 rounded-xl px-3 py-2.5 transition',
                               'bg-white/10 text-white shadow-inner shadow-white/5' => $active,
                               'text-slate-300 hover:bg-white/5 hover:text-white' => ! $active,
                           ])>
                            <span @class(['grid size-9 place-items-center rounded-lg transition', 'bg-brand-500 text-white' => $active, 'bg-white/5 text-slate-400 group-hover:text-white' => ! $active])>
                                <x-dynamic-component :component="$item['icon']" class="size-5" />
                            </span>
                            <span class="leading-tight">
                                <span class="block text-sm font-semibold">{{ $item['label'] }}</span>
                                <span class="block text-xs text-slate-500">{{ $item['desc'] }}</span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($user->role->canAccessAdmin())
            <div>
                <p class="px-3 text-[11px] font-semibold tracking-[.14em] text-slate-500 uppercase">Gestão</p>
                <ul class="mt-3 space-y-1">
                    <li>
                        <a href="{{ url('/admin') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-slate-300 transition hover:bg-white/5 hover:text-white">
                            <span class="grid size-9 place-items-center rounded-lg bg-white/5 text-slate-400 group-hover:text-white"><x-heroicon-o-squares-2x2 class="size-5" /></span>
                            <span class="text-sm font-semibold">Administração</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ url('/admin/reports') }}" class="group flex items-center gap-3 rounded-xl px-3 py-2.5 text-slate-300 transition hover:bg-white/5 hover:text-white">
                            <span class="grid size-9 place-items-center rounded-lg bg-white/5 text-slate-400 group-hover:text-white"><x-heroicon-o-chart-bar class="size-5" /></span>
                            <span class="text-sm font-semibold">Relatórios</span>
                        </a>
                    </li>
                </ul>
            </div>
        @endif
    </nav>

    {{-- UBS e usuário --}}
    <div class="space-y-3 border-t border-white/5 p-4">
        @if ($user->unit)
            <div class="rounded-xl bg-white/[.04] p-3 ring-1 ring-white/5">
                <div class="flex items-center gap-2 text-[11px] font-semibold tracking-wider text-slate-500 uppercase">
                    <span class="size-1.5 rounded-full bg-emerald-400"></span> Unidade
                </div>
                <div class="mt-1 truncate text-sm font-semibold text-white">{{ $user->unit->name }}</div>
                <div class="truncate text-xs text-slate-400">{{ $user->tenant?->name }}</div>
            </div>
        @endif
        <div class="flex items-center gap-3 px-1">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gradient-to-br from-cyan to-brand-600 text-xs font-bold text-white">{{ $initials }}</span>
            <div class="min-w-0 flex-1 leading-tight">
                <div class="truncate text-sm font-semibold text-white">{{ $user->name }}</div>
                <div class="truncate text-xs text-slate-400">{{ $user->role->label() }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="grid size-9 place-items-center rounded-lg text-slate-400 transition hover:bg-white/10 hover:text-white" title="Sair" aria-label="Sair">
                    <x-heroicon-o-arrow-right-start-on-rectangle class="size-5" />
                </button>
            </form>
        </div>
    </div>
</aside>

<div x-show="menu" x-transition.opacity x-cloak @click="menu = false" class="fixed inset-0 z-30 bg-ink-950/60 backdrop-blur-sm lg:hidden"></div>

<div class="lg:pl-72">
    {{-- Barra superior --}}
    <header class="sticky top-0 z-20 flex h-16 items-center gap-4 border-b border-slate-200/80 bg-white/85 px-4 backdrop-blur-lg sm:px-8">
        <button class="grid size-10 place-items-center rounded-lg text-slate-600 hover:bg-slate-100 lg:hidden" @click="menu = true" aria-label="Abrir menu">
            <x-heroicon-o-bars-3 class="size-6" />
        </button>
        <div class="lg:hidden"><x-brand-logo /></div>

        <div class="hidden items-center gap-2 text-sm text-slate-500 lg:flex">
            <span>{{ $user->unit?->name ?? $user->tenant?->name ?? 'LewSoft' }}</span>
            <x-heroicon-m-chevron-right class="size-4 text-slate-300" />
            <span class="font-semibold text-slate-900">{{ $title ?? '' }}</span>
        </div>

        <div class="ml-auto flex items-center gap-3"
             x-data="{ now: new Date() }" x-init="setInterval(() => now = new Date(), 1000)">
            <span class="hidden items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/15 sm:inline-flex">
                <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span></span>
                Ao vivo
            </span>
            <div class="text-right leading-tight">
                <div class="tabular font-display text-lg font-bold text-slate-900" x-text="now.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })"></div>
                <div class="hidden text-[11px] text-slate-500 sm:block" x-text="(d => d.charAt(0).toUpperCase() + d.slice(1))(now.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: 'short' }))"></div>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-[1400px] px-4 py-6 sm:px-8 sm:py-8">
        {{ $slot }}
    </main>
</div>

{{-- Avisos --}}
<div x-data="{ items: [] }"
     x-on:toast.window="const d = $event.detail?.[0] ?? $event.detail; const id = Date.now() + Math.random(); items.push({ id, ...d }); setTimeout(() => items = items.filter(i => i.id !== id), 5000)"
     class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2" aria-live="polite">
    <template x-for="t in items" :key="t.id">
        <div x-transition class="pointer-events-auto flex items-start gap-3 rounded-xl bg-white p-4 shadow-lift ring-1 ring-slate-200">
            <span class="mt-0.5 grid size-6 shrink-0 place-items-center rounded-full"
                  :class="{ 'bg-red-100 text-red-600': t.type === 'error', 'bg-emerald-100 text-emerald-600': t.type === 'success', 'bg-brand-100 text-brand-600': !t.type || t.type === 'info' }">
                <svg viewBox="0 0 20 20" fill="currentColor" class="size-4"><circle cx="10" cy="10" r="4"/></svg>
            </span>
            <p class="text-sm font-medium text-slate-700" x-text="t.message"></p>
        </div>
    </template>
</div>
@livewireScripts
</body>
</html>
