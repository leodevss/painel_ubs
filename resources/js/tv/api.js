// Chamadas HTTP da TV. Token do dispositivo vai no header Authorization.
const TOKEN_KEY = 'painel-ubs.tv-token';

export function readToken() {
    // Link de vinculação: /tv#token=XXXX (o "#" não é enviado ao servidor nem fica em log).
    const match = location.hash.match(/token=([A-Za-z0-9]+)/);
    if (match) {
        saveToken(match[1]);
        history.replaceState(null, '', location.pathname);
    }
    try {
        return localStorage.getItem(TOKEN_KEY);
    } catch {
        return null;
    }
}

export function saveToken(token) {
    try {
        localStorage.setItem(TOKEN_KEY, token);
    } catch {
        /* sem armazenamento: a TV terá que ser vinculada de novo */
    }
}

export function clearToken() {
    try {
        localStorage.removeItem(TOKEN_KEY);
    } catch {}
}

export class Api {
    constructor(token) {
        this.token = token;
    }

    async request(path, options = {}) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), options.timeout ?? 8000);
        try {
            const res = await fetch(`/tv/api/${path}`, {
                method: options.method ?? 'GET',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    Authorization: `Bearer ${this.token}`,
                },
                body: options.body ? JSON.stringify(options.body) : undefined,
                signal: controller.signal,
                cache: 'no-store',
            });
            if (res.status === 401) {
                const err = new Error('unauthorized');
                err.unauthorized = true;
                throw err;
            }
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return await res.json();
        } finally {
            clearTimeout(timer);
        }
    }

    config() { return this.request('config'); }
    calls(after = 0) { return this.request(`calls?after=${after}`); }
    playlist() { return this.request('playlist', { timeout: 15000 }); }
    heartbeat(body) { return this.request('heartbeat', { method: 'POST', body }); }
    authorize(socketId, channelName) {
        return this.request('broadcasting/auth', { method: 'POST', body: { socket_id: socketId, channel_name: channelName } });
    }

    /** MP3 da chamada (voz da nuvem). */
    async speechBlob(path) {
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 6000);
        try {
            const res = await fetch(path, { headers: { Authorization: `Bearer ${this.token}` }, signal: controller.signal });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            return await res.blob();
        } finally {
            clearTimeout(timer);
        }
    }
}
