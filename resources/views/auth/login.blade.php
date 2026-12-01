<!DOCTYPE html>
<html lang="pt-BR" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#0b1b2e">
    <title>Entrar · Painel UBS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full bg-white font-sans text-slate-900">
<div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

    {{-- Apresentação --}}
    <section class="relative hidden overflow-hidden bg-ink-900 lg:flex lg:flex-col">
        <div class="absolute inset-0 bg-[radial-gradient(900px_520px_at_85%_0%,rgba(27,120,194,.45),transparent_60%),radial-gradient(700px_420px_at_0%_100%,rgba(18,184,230,.18),transparent_60%)]"></div>
        <div class="absolute inset-0 opacity-[.07] [background-image:linear-gradient(white_1px,transparent_1px),linear-gradient(90deg,white_1px,transparent_1px)] [background-size:48px_48px]"></div>

        <div class="relative flex flex-1 flex-col justify-between p-12 xl:p-16">
            <x-brand-logo dark />

            <div class="max-w-xl">
                <h1 class="font-display text-4xl leading-[1.1] font-extrabold tracking-tight text-white xl:text-5xl">
                    Cada paciente chamado<br>na hora certa, <span class="bg-gradient-to-r from-cyan to-brand-300 bg-clip-text text-transparent">pelo nome.</span>
                </h1>
                <p class="mt-5 text-lg text-slate-300">Recepção, consultórios e a TV da sala de espera conectados em tempo real.</p>

                {{-- Prévia da TV --}}
                <div class="mt-10 rounded-2xl bg-black/40 p-2 shadow-2xl ring-1 ring-white/10 backdrop-blur">
                    <div class="grid aspect-[16/7] grid-cols-[1fr_32%] overflow-hidden rounded-xl">
                        <div class="relative flex flex-col items-center justify-center bg-gradient-to-br from-brand-500 to-brand-800 text-center text-white">
                            <span class="text-[10px] font-bold tracking-[.3em] text-sky-200 uppercase">Chamando</span>
                            <span class="mt-1 font-display text-4xl font-extrabold tracking-tight">MARIA S.</span>
                            <span class="mt-1 text-sm font-bold text-sky-200">C014</span>
                            <span class="mt-3 rounded-lg bg-white px-4 py-1 font-display text-lg font-extrabold text-ink-900">Sala 3</span>
                        </div>
                        <div class="space-y-1.5 bg-ink-950 p-3">
                            <p class="text-[9px] font-bold tracking-[.2em] text-slate-500 uppercase">Últimas</p>
                            @foreach ([['JOÃO P.', 'Sala 1'], ['T022', 'Sala 4'], ['ANA L.', 'Sala 2']] as [$n, $r])
                                <div class="flex justify-between rounded-md bg-white/5 px-2 py-1.5 text-[11px] font-bold text-white"><span>{{ $n }}</span><span class="text-cyan">{{ $r }}</span></div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <ul class="grid grid-cols-3 gap-6 text-sm">
                @foreach ([
                    ['heroicon-o-speaker-wave', 'Chamada com voz', 'Senha ou nome abreviado'],
                    ['heroicon-o-shield-check', 'LGPD por padrão', 'Sem expor o paciente'],
                    ['heroicon-o-signal', 'Internet fraca', 'Vídeos guardados na TV'],
                ] as [$icon, $t, $d])
                    <li>
                        <x-dynamic-component :component="$icon" class="size-6 text-cyan" />
                        <p class="mt-2 font-semibold text-white">{{ $t }}</p>
                        <p class="text-slate-400">{{ $d }}</p>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Formulário --}}
    <section class="flex flex-col justify-center px-6 py-12 sm:px-12">
        <div class="mx-auto w-full max-w-sm">
            <div class="lg:hidden"><x-brand-logo /></div>

            <h2 class="mt-10 font-display text-3xl font-extrabold tracking-tight lg:mt-0">Bem-vindo(a) de volta</h2>
            <p class="mt-2 text-slate-500">Entre com o e-mail e a senha fornecidos pela coordenação da sua UBS.</p>

            <form method="POST" action="{{ url('/login') }}" class="mt-10 space-y-5" x-data="{ show: false, loading: false }" @submit="loading = true">
                @csrf
                <div>
                    <label for="email" class="label">E-mail</label>
                    <div class="relative">
                        <x-heroicon-o-envelope class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus class="input py-3 pl-11" placeholder="voce@prefeitura.sc.gov.br">
                    </div>
                    @error('email') <p class="error"><x-heroicon-m-exclamation-circle class="size-4" />{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="password" class="label">Senha</label>
                    <div class="relative">
                        <x-heroicon-o-lock-closed class="pointer-events-none absolute top-1/2 left-3.5 size-5 -translate-y-1/2 text-slate-400" />
                        <input id="password" name="password" :type="show ? 'text' : 'password'" type="password" autocomplete="current-password" required class="input py-3 pr-11 pl-11" placeholder="••••••••">
                        <button type="button" @click="show = !show" class="absolute top-1/2 right-2 grid size-8 -translate-y-1/2 place-items-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-600" :aria-label="show ? 'Ocultar senha' : 'Mostrar senha'">
                            <x-heroicon-o-eye class="size-5" x-show="!show" />
                            <x-heroicon-o-eye-slash class="size-5" x-show="show" x-cloak />
                        </button>
                    </div>
                </div>

                <label class="flex items-center gap-2.5 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 text-brand-500 focus:ring-brand-500">
                    Manter conectado neste computador
                </label>

                <button class="btn-primary w-full py-3.5 text-[15px]" :disabled="loading">
                    <svg x-show="loading" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    Entrar
                </button>
            </form>

            <div class="mt-10 flex items-start gap-3 rounded-xl bg-slate-50 p-4 text-sm text-slate-600 ring-1 ring-slate-200/70">
                <x-heroicon-o-question-mark-circle class="size-5 shrink-0 text-slate-400" />
                <p>Esqueceu a senha? Peça ao coordenador da UBS para criar uma nova no painel de administração.</p>
            </div>

            <p class="mt-10 text-xs text-slate-400">© {{ date('Y') }} LewSoft · Soluções em Tecnologia</p>
        </div>
    </section>
</div>
@livewireScripts
</body>
</html>
