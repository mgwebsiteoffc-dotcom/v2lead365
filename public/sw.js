/*
 * Lead365 service worker.
 *
 * Deliberately minimal: it makes the app installable and shows a friendly
 * page when the network is down. It never caches CRM pages or API/form
 * responses - they are per-user, carry CSRF tokens, and must not survive a
 * logout on a shared phone. Bump CACHE_VERSION whenever this file changes.
 */
const CACHE_VERSION = 'v2';
const STATIC_CACHE = `lead365-static-${CACHE_VERSION}`;
const OFFLINE_URL = '/offline.html';
const PRECACHE = [
    OFFLINE_URL,
    '/android-chrome-192x192.png',
    '/android-chrome-512x512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE)
            .then((cache) => cache.addAll(PRECACHE))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys
                    .filter((key) => key.startsWith('lead365-') && key !== STATIC_CACHE)
                    .map((key) => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    // Page loads: always go to the network; only fall back when offline.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Vite build output is content-hashed, so it is safe to cache forever.
    if (url.pathname.startsWith('/build/assets/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }

                return fetch(request).then((response) => {
                    // Only keep real JS/CSS. If a build file is missing, the server answers with the
                    // app's HTML page and status 200; caching that would keep Alpine (menus, modals,
                    // sidebar) broken on every later visit, even after a fresh deploy.
                    const type = response.headers.get('content-type') || '';
                    if (response.ok && /javascript|text\/css/.test(type)) {
                        const copy = response.clone();
                        caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
                    }

                    return response;
                });
            })
        );
    }
});
