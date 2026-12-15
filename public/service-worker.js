/*
 * Frickend — Service Worker seguro para producción (PWA).
 *
 * Política estricta de caché:
 *  - Cachea ÚNICAMENTE assets estáticos (CSS, JS, iconos, fuentes, manifest).
 *  - Excluye explícitamente cualquier petición distinta de GET (POST, PUT, DELETE...),
 *    rutas /livewire/*, /login, /register, /registro, /logout y cualquier navegación HTML
 *    dinámica para evitar sesiones congeladas o errores 419 Page Expired.
 */

const CACHE_NAME = 'frickend-v1-static';

const PRECACHE_URLS = [
    '/manifest.json',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
    '/icons/icon-512-maskable.png',
];

const EXCLUDED_PREFIXES = [
    '/livewire',
    '/login',
    '/register',
    '/registro',
    '/logout',
    '/up',
];

const STATIC_EXTENSIONS = /\.(?:css|js|mjs|woff2?|ttf|otf|png|jpe?g|webp|svg|ico)$/i;

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(PRECACHE_URLS))
            .then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key)),
            ))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Nunca interceptar POST ni otros métodos mutantes (evita romper CSRF / Livewire).
    if (request.method !== 'GET') {
        return;
    }

    // Nunca cachear navegaciones HTML dinámicas ni páginas autenticadas.
    if (request.mode === 'navigate') {
        return;
    }

    const url = new URL(request.url);

    // Solo assets del mismo origen (imágenes externas de TMDB/IGDB las gestiona HTTP).
    if (url.origin !== self.location.origin) {
        return;
    }

    // Exclusión explícita de endpoints de Livewire y autenticación.
    if (EXCLUDED_PREFIXES.some((prefix) => url.pathname === prefix || url.pathname.startsWith(prefix + '/'))) {
        return;
    }

    const isStaticAsset =
        url.pathname.startsWith('/build/')
        || url.pathname.startsWith('/icons/')
        || url.pathname === '/manifest.json'
        || STATIC_EXTENSIONS.test(url.pathname);

    if (!isStaticAsset) {
        return;
    }

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) {
                return cached;
            }

            return fetch(request).then((response) => {
                if (response && response.ok && response.type === 'basic') {
                    const copy = response.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));
                }

                return response;
            });
        }),
    );
});
