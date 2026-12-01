// Service Worker da TV: guarda a própria página e os arquivos do app
// para a TV abrir mesmo se ligar sem internet. Vídeos ficam no cache "painel-ubs-media-v1"
// (gerenciado pela página).
const SHELL = 'painel-ubs-shell-v1';

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== location.origin) return;

    // API: sempre rede (chamadas não podem vir de cache).
    if (url.pathname.startsWith('/tv/api/')) return;

    // Página da TV: rede primeiro, cache se estiver sem internet.
    if (req.mode === 'navigate' && url.pathname === '/tv') {
        event.respondWith(
            fetch(req)
                .then((res) => {
                    const copy = res.clone();
                    caches.open(SHELL).then((c) => c.put('/tv', copy));
                    return res;
                })
                .catch(() => caches.match('/tv')),
        );
        return;
    }

    // JS/CSS do build (nome com hash, nunca muda): cache primeiro.
    if (url.pathname.startsWith('/build/') || url.pathname === '/tv.webmanifest') {
        event.respondWith(
            caches.match(req).then((hit) => hit || fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(SHELL).then((c) => c.put(req, copy));
                return res;
            })),
        );
    }
});
