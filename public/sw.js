const CACHE_NAME = 'nextask-static-v1';

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const cacheNames = await caches.keys();

        await Promise.all(cacheNames
            .filter((name) => name.startsWith('nextask-static-') && name !== CACHE_NAME)
            .map((name) => caches.delete(name)));

        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => new Response(
            '<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Offline - Nextask</title><body><h1>Anda sedang offline</h1><p>Hubungkan kembali ke internet untuk membuka Nextask.</p></body></html>',
            {
                status: 503,
                headers: {
                    'Cache-Control': 'no-store',
                    'Content-Type': 'text/html; charset=utf-8',
                },
            },
        )));

        return;
    }

    if (!isCacheableAsset(url.pathname)) {
        return;
    }

    event.respondWith(networkFirst(request));
});

function isCacheableAsset(pathname) {
    return pathname.startsWith('/build/assets/')
        || pathname.startsWith('/icons/')
        || pathname === '/manifest.json'
        || pathname === '/images/brand/logo.svg'
        || pathname === '/favicon.ico';
}

async function networkFirst(request) {
    let response;

    try {
        response = await fetch(request);
    } catch (networkError) {
        const cache = await caches.open(CACHE_NAME);
        const cachedResponse = await cache.match(request);

        if (cachedResponse) {
            return cachedResponse;
        }

        throw networkError;
    }

    if (response.ok && response.type === 'basic') {
        try {
            const cache = await caches.open(CACHE_NAME);
            await cache.put(request, response.clone());
        } catch (cacheError) {
            console.error('Gagal menyimpan aset Nextask ke cache.', cacheError);
        }
    }

    return response;
}
