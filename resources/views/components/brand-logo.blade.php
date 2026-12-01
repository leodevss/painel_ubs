@props(['dark' => false])
{{-- Marca do Painel UBS: tela com ondas de som. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5']) }}>
    <svg viewBox="0 0 40 40" class="size-9 shrink-0" aria-hidden="true">
        <defs>
            <linearGradient id="lg-logo" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#12b8e6"/>
                <stop offset="1" stop-color="#1b78c2"/>
            </linearGradient>
        </defs>
        <rect width="40" height="40" rx="11" fill="url(#lg-logo)"/>
        <rect x="8" y="11" width="17" height="13" rx="2.5" fill="none" stroke="#fff" stroke-width="2.4"/>
        <path d="M13 29h7" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>
        <path d="M28.5 14.5a6 6 0 0 1 0 8M31.8 11.5a10.5 10.5 0 0 1 0 14" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" opacity=".9"/>
    </svg>
    <span class="leading-none">
        <span @class(['block font-display text-[15px] font-extrabold tracking-tight', 'text-white' => $dark, 'text-slate-900' => ! $dark])>Painel UBS</span>
        <span @class(['mt-1 block text-[11px] font-medium', 'text-slate-400' => $dark, 'text-slate-500' => ! $dark])>Chamada de pacientes</span>
    </span>
</span>
