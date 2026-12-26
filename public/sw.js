// Service worker de Bicicletería Bálsamo.
// Estrategia conservadora: las páginas (Livewire, CSRF, sesión) SIEMPRE van a la red;
// solo se cachean los assets con hash de Vite (/build/*), íconos e imágenes.
// Si no hay conexión, las navegaciones muestran /offline.html.
const VERSION = 'v1';
const STATIC_CACHE = `balsamo-static-${VERSION}`;
const PRECACHE = [
    '/offline.html',
    '/icons/icon-192.png',
    '/images/logo-balsamo.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => k.startsWith('balsamo-') && k !== STATIC_CACHE).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Navegaciones: red primero, página offline si falla.
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match('/offline.html')));
        return;
    }

    // Assets estáticos: caché primero (los de /build llevan hash, nunca cambian).
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/images/')) {
        event.respondWith(
            caches.match(req).then((cached) => cached || fetch(req).then((res) => {
                if (res.ok) {
                    const copy = res.clone();
                    caches.open(STATIC_CACHE).then((cache) => cache.put(req, copy));
                }
                return res;
            }))
        );
    }
    // Todo lo demás (Livewire, API, etc.) pasa directo a la red.
});
