// Vídeos e imagens ficam guardados na TV (Cache API). A URL já contém o hash do arquivo,
// então arquivo alterado = URL nova = download novo; o resto vem do cache.
const CACHE = 'painel-ubs-media-v1';

export async function isCached(url) {
    if (!('caches' in window)) return false;
    const cache = await caches.open(CACHE);
    return !!(await cache.match(url));
}

export async function objectUrlFor(url) {
    if (!('caches' in window)) return null;
    const cache = await caches.open(CACHE);
    const res = await cache.match(url);
    if (!res) return null;
    return URL.createObjectURL(await res.blob());
}

/** Baixa um por vez para não derrubar a internet da UBS. */
export async function syncAll(items, onProgress = () => {}) {
    if (!('caches' in window)) return 0;
    const cache = await caches.open(CACHE);
    const wanted = new Set(items.map((i) => i.url));

    // Remove o que saiu da playlist.
    for (const req of await cache.keys()) {
        if (!wanted.has(new URL(req.url).pathname + new URL(req.url).search) && !wanted.has(req.url)) {
            await cache.delete(req);
        }
    }

    let cached = 0;
    for (const item of items) {
        if (await cache.match(item.url)) {
            cached++;
            continue;
        }
        try {
            const res = await fetch(item.url, { cache: 'no-store' });
            if (res.ok) {
                await cache.put(item.url, res);
                cached++;
                onProgress(item);
            }
        } catch {
            /* tenta de novo na próxima sincronização */
        }
    }
    return cached;
}
