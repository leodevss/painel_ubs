import { Api, clearToken, readToken, saveToken } from './api';
import { Announcer } from './announcer';
import { syncAll } from './media-cache';
import { Player } from './player';
import { connect } from './realtime';

const $ = (id) => document.getElementById(id);
const app = $('app');
const cfg = window.TV_CONFIG;

const POLL_MS = 4000; // reserva quando o WebSocket cai
const HEARTBEAT_MS = 60000;
const PLAYLIST_MS = 30 * 60000;
const HISTORY_SIZE = 5;

const state = {
    lastId: 0,
    seen: new Set(),
    queue: [],
    busy: false,
    wsUp: false,
    httpUp: true,
    pollTimer: null,
    displaySeconds: 12,
    mediaCached: 0,
    history: [], // só em memória: a TV não guarda nomes
};

/* ---------- Relógio ---------- */
function tick() {
    const d = new Date();
    $('time').textContent = d.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' });
    const date = d.toLocaleDateString('pt-BR', { weekday: 'long', day: '2-digit', month: 'long' });
    $('date').textContent = date.charAt(0).toUpperCase() + date.slice(1);
}
tick();
setInterval(tick, 5000);

/* ---------- Conexão ---------- */
function renderStatus() {
    $('offline').hidden = state.wsUp || state.httpUp;
    const foot = $('net-text').parentElement;
    foot.classList.toggle('ok', state.wsUp);
    $('net-text').textContent = state.wsUp ? 'conectado em tempo real' : state.httpUp ? 'conexão lenta: verificando a cada 4 s' : 'sem conexão';
}

/* ---------- Histórico ---------- */
function renderHistory(fresh = false) {
    const ol = $('history');
    ol.replaceChildren(...state.history.map((c, i) => {
        const li = document.createElement('li');
        if (fresh && i === 0) li.className = 'new';
        const who = document.createElement('div');
        who.className = 'who';
        who.textContent = c.name ?? c.code;
        if (c.name && c.code) {
            const small = document.createElement('small');
            small.textContent = c.code;
            who.appendChild(small);
        }
        const room = document.createElement('div');
        room.className = 'room';
        room.textContent = c.room;
        li.append(who, room);
        return li;
    }));
}

/* ---------- Chamadas ---------- */
function enqueue(call, { silent = false } = {}) {
    if (!call || state.seen.has(call.id)) return;
    state.seen.add(call.id);
    state.lastId = Math.max(state.lastId, call.id);

    if (silent) {
        state.history = [call, ...state.history.filter((h) => !(h.code === call.code && h.room === call.room))].slice(0, HISTORY_SIZE);
        renderHistory();
        return;
    }

    state.queue.push(call);
    processQueue();
}

async function processQueue() {
    if (state.busy || !state.queue.length) return;
    state.busy = true;
    const call = state.queue.shift();

    // Rechamada do mesmo paciente não duplica a lista lateral.
    state.history = [call, ...state.history.filter((h) => !(h.code === call.code && h.room === call.room))].slice(0, HISTORY_SIZE);
    renderHistory(true);

    $('call-name').textContent = call.name ?? '';
    $('call-code').textContent = call.code ?? '';
    $('call-room').textContent = call.room;

    player.pause();
    app.dataset.calling = '1';
    renderSound();

    const minShow = new Promise((r) => setTimeout(r, state.displaySeconds * 1000));
    await announcer.announce(call.speech, call.audio ? () => api.speechBlob(call.audio) : null);
    // Se chegaram outras chamadas, encurta a exibição desta.
    if (!state.queue.length) await minShow;

    app.dataset.calling = '0';
    state.busy = false;

    if (state.queue.length) {
        setTimeout(processQueue, 400);
    } else {
        setTimeout(() => !state.busy && player.resume(), 500);
    }
}

/* ---------- Polling de reserva e recuperação ---------- */
async function fetchMissed({ silent = false } = {}) {
    try {
        const { calls } = await api.calls(state.lastId);
        state.httpUp = true;
        const recent = Date.now() - 2 * 60000;
        calls.forEach((c) => enqueue(c, { silent: silent || new Date(c.called_at).getTime() < recent }));
    } catch (err) {
        if (err.unauthorized) return unpair();
        state.httpUp = false;
    }
    renderStatus();
}

function setPolling(on) {
    clearInterval(state.pollTimer);
    state.pollTimer = on ? setInterval(fetchMissed, POLL_MS) : null;
}

/* ---------- Campanhas ---------- */
async function syncPlaylist() {
    try {
        const { items } = await api.playlist();
        // Mostra já o que estiver guardado; baixa o resto em segundo plano.
        player.setItems(items);
        state.mediaCached = await syncAll(items);
        player.setItems(items);
    } catch (err) {
        if (err.unauthorized) unpair();
    }
}

async function heartbeat() {
    try {
        await api.heartbeat({ version: cfg.version, media_cached: state.mediaCached });
        state.httpUp = true;
    } catch (err) {
        if (err.unauthorized) return unpair();
        state.httpUp = false;
    }
    renderStatus();
}

/* ---------- Som ---------- */
let confirmed = false;
let unlocking = false;

/**
 * Qualquer clique, toque ou tecla (controle remoto) libera o som, a qualquer momento.
 * O primeiro desbloqueio confirma em voz alta: quem instala a TV sabe na hora que funciona.
 */
async function onUserGesture() {
    if (unlocking || (confirmed && announcer.canPlay())) return;
    unlocking = true;
    $('unlock').hidden = true;
    const ok = await announcer.unlock({ confirm: !confirmed });
    confirmed ||= ok;
    unlocking = false;
    renderSound();
}

['pointerdown', 'keydown', 'touchstart'].forEach((ev) => document.addEventListener(ev, onUserGesture, { passive: true }));

async function ensureAudio() {
    announcer.onBlocked = () => renderSound();
    await announcer.unlock(); // com tempo-limite: nunca fica pendurado
    await announcer.probeSpeech(); // voz liberada sem clique? (quiosque com autoplay: sim)
    if (!announcer.canPlay() && !confirmed) $('unlock').hidden = false;
    renderSound();
}

/** Aviso discreto quando o som está bloqueado (a tela de clique cobre só na abertura). */
function renderSound() {
    $('muted').hidden = announcer.canPlay();
}

/* ---------- Mouse: aparece ao mexer, some depois de 3 s parado ---------- */
let cursorTimer = null;
document.addEventListener('pointermove', () => {
    document.body.classList.add('show-cursor');
    clearTimeout(cursorTimer);
    cursorTimer = setTimeout(() => document.body.classList.remove('show-cursor'), 3000);
});

/* ---------- Vinculação ---------- */
function unpair() {
    clearToken();
    location.reload();
}

function showPairing() {
    app.dataset.state = 'pairing';
    $('pair').hidden = false;
    $('pair-form').addEventListener('submit', (e) => {
        e.preventDefault();
        const token = $('pair-token').value.trim();
        if (token) {
            saveToken(token);
            location.reload();
        }
    });
}

/* ---------- Início ---------- */
const token = readToken();
const announcer = new Announcer();
const player = new Player({ video: $('video'), image: $('image'), idle: $('idle') });
let api = null;

async function boot() {
    if (!token) return showPairing();
    api = new Api(token);

    let conf;
    try {
        conf = await api.config();
        try { localStorage.setItem('painel-ubs.tv-config', JSON.stringify(conf)); } catch {}
    } catch (err) {
        if (err.unauthorized) return unpair();
        // Sem rede ao ligar: usa a última configuração conhecida e segue tentando.
        try { conf = JSON.parse(localStorage.getItem('painel-ubs.tv-config')); } catch {}
        if (!conf) return setTimeout(boot, 10000);
        state.httpUp = false;
    }

    $('unit-name').textContent = conf.unit.name;
    $('tenant-name').textContent = conf.unit.tenant;
    if (conf.unit.logo) {
        $('logo').src = conf.unit.logo;
        $('logo').hidden = false;
    }
    announcer.configure(conf.voice);
    state.displaySeconds = conf.display_seconds;
    app.dataset.state = 'ready';

    ensureAudio();
    await fetchMissed({ silent: true }); // carrega as últimas chamadas sem tocar

    connect({
        api,
        reverb: cfg.reverb,
        channel: conf.channel,
        onCall: (call) => enqueue(call),
        onStatus: (up) => {
            const wasDown = !state.wsUp;
            state.wsUp = up;
            setPolling(!up);
            if (up && wasDown) fetchMissed(); // ao reconectar, pede o que perdeu
            renderStatus();
        },
    });

    syncPlaylist();
    setInterval(syncPlaylist, PLAYLIST_MS);
    heartbeat();
    setInterval(heartbeat, HEARTBEAT_MS);

    // Recarrega a página de madrugada para pegar atualizações do sistema.
    setInterval(() => {
        const h = new Date().getHours();
        if (h === 3 && !state.busy) location.reload();
    }, 50 * 60000);
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/tv-sw.js', { scope: '/tv' }).catch(() => {});
}

boot();
