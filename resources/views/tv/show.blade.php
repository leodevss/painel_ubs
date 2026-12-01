<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#07111f">
    <title>Painel UBS · TV</title>
    <link rel="manifest" href="/tv.webmanifest">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@500;600;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
    <script>
        window.TV_CONFIG = @json(['reverb' => $reverb, 'version' => config('app.tv_version', '1.1.0')]);
    </script>
    @vite(['resources/css/tv.css', 'resources/js/tv/main.js'])
</head>
<body>
<div id="app" class="tv" data-state="booting" data-calling="0">

    <header class="tv-bar">
        <div class="tv-brand">
            <img id="logo" alt="" hidden>
            <svg id="mark" viewBox="0 0 40 40" class="tv-mark" aria-hidden="true">
                <defs><linearGradient id="tvg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#12b8e6"/><stop offset="1" stop-color="#1b78c2"/></linearGradient></defs>
                <rect width="40" height="40" rx="11" fill="url(#tvg)"/>
                <rect x="8" y="11" width="17" height="13" rx="2.5" fill="none" stroke="#fff" stroke-width="2.4"/>
                <path d="M13 29h7" stroke="#fff" stroke-width="2.4" stroke-linecap="round"/>
                <path d="M28.5 14.5a6 6 0 0 1 0 8M31.8 11.5a10.5 10.5 0 0 1 0 14" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round"/>
            </svg>
            <div>
                <div id="unit-name" class="tv-unit">Painel UBS</div>
                <div id="tenant-name" class="tv-tenant">Secretaria Municipal de Saúde</div>
            </div>
        </div>
        <div class="tv-clock">
            <b id="time">--:--</b>
            <span id="date"></span>
        </div>
    </header>

    <main class="tv-main">
        <section class="tv-stage">
            {{-- Campanhas --}}
            <div id="media" class="tv-media">
                <video id="video" muted playsinline preload="auto"></video>
                <img id="image" alt="">
                <div id="idle" class="tv-idle">
                    <div class="tv-idle-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/></svg>
                    </div>
                    <div class="tv-idle-title">Aguarde ser chamado</div>
                    <div class="tv-idle-sub">Fique atento à tela e ao aviso sonoro.<br>Seu nome ou sua senha aparecerão aqui.</div>
                </div>
            </div>

            {{-- Chamada --}}
            <div id="call" class="tv-call" aria-live="assertive">
                <div class="tv-call-rings" aria-hidden="true"><i></i><i></i><i></i></div>
                <div class="tv-call-body">
                    <div class="tv-call-label"><span></span>Chamando</div>
                    <div id="call-name" class="tv-call-name"></div>
                    <div id="call-code" class="tv-call-code"></div>
                    <div class="tv-call-go">
                        <span class="tv-call-go-label">Dirija-se à</span>
                        <span id="call-room" class="tv-call-room"></span>
                    </div>
                </div>
            </div>
        </section>

        <aside class="tv-side">
            <h2>Últimas chamadas</h2>
            <ol id="history"></ol>
            <div class="tv-side-empty" id="history-empty">As chamadas aparecem aqui.</div>
        </aside>
    </main>

    <footer class="tv-foot">
        <span>Tenha em mãos seu documento com foto e o cartão do SUS.</span>
        <span class="tv-foot-status"><i id="net-dot"></i><span id="net-text">conectando…</span></span>
    </footer>

    <div id="offline" class="tv-offline" hidden>sem conexão: as chamadas voltam assim que a internet retornar</div>
    <div id="muted" class="tv-muted-badge" hidden>🔇 Som bloqueado pelo navegador: clique em qualquer lugar da tela</div>

    {{-- Primeiro uso: vincular a TV --}}
    <div id="pair" class="tv-overlay" hidden>
        <div class="tv-overlay-box">
            <h1>TV não vinculada</h1>
            <p>No painel administrativo, abra <b>Dispositivos → TVs → Criar</b> e abra nesta TV o link de vinculação gerado.</p>
            <p class="tv-muted">Ou digite o código da TV:</p>
            <form id="pair-form">
                <input id="pair-token" autocomplete="off" placeholder="Código da TV">
                <button>Vincular</button>
            </form>
        </div>
    </div>

    {{-- O navegador só libera som depois de um clique. Em navegador quiosque com autoplay, esta tela não aparece. --}}
    <button id="unlock" class="tv-unlock" hidden>
        <span class="tv-unlock-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M11 5 6 9H2v6h4l5 4V5z"/><path d="M15.5 8.5a5 5 0 0 1 0 7M19 5a10 10 0 0 1 0 14"/></svg>
        </span>
        <span class="tv-unlock-title">Clique para iniciar a TV</span>
        <span class="tv-unlock-sub">O navegador só libera o som da chamada depois de um clique.<br>Você vai ouvir “Som ativado”.</span>
    </button>
</div>
</body>
</html>
