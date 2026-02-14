// CleanShare — Service Worker
// Handles offline caching and PWA behaviour

const CACHE_NAME = 'cleanshare-v1.0.0';
const OFFLINE_URL = '/offline.html';

// Assets to pre-cache on install
const PRECACHE_ASSETS = [
    '/',
    '/manifest.json',
    '/assets/favicon/web-app-manifest-192x192.png',
    '/assets/favicon/web-app-manifest-512x512.png',
    OFFLINE_URL,
];

// ── Install ──────────────────────────────────────────────────────────────────
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS);
        }).then(() => self.skipWaiting())
    );
});

// ── Activate ─────────────────────────────────────────────────────────────────
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames
                    .filter(name => name !== CACHE_NAME)
                    .map(name => caches.delete(name))
            );
        }).then(() => self.clients.claim())
    );
});

// ── Fetch Strategy ───────────────────────────────────────────────────────────
self.addEventListener('fetch', (event) => {
    const { request } = event;
    const url = new URL(request.url);

    // Skip non-GET and cross-origin requests
    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Network-first for PHP (always fresh cleaning results)
    if (url.pathname.endsWith('.php') || url.pathname === '/') {
        event.respondWith(networkFirst(request));
        return;
    }

    // Cache-first for static assets (fonts, icons, etc.)
    event.respondWith(cacheFirst(request));
});

// Network-first: try network, fall back to cache, then offline page
async function networkFirst(request) {
    try {
        const networkResponse = await fetch(request);
        if (networkResponse.ok) {
            const cache = await caches.open(CACHE_NAME);
            cache.put(request, networkResponse.clone());
        }
        return networkResponse;
    } catch {
        const cached = await caches.match(request);
        if (cached) return cached;
        return caches.match(OFFLINE_URL);
    }
}

// Cache-first: serve from cache, update in background
async function cacheFirst(request) {
    const cached = await caches.match(request);
    if (cached) {
        // Update cache in background
        fetch(request).then((response) => {
            if (response.ok) {
                caches.open(CACHE_NAME).then(cache => cache.put(request, response));
            }
        }).catch(() => {});
        return cached;
    }
    try {
        const response = await fetch(request);
        if (response.ok) {
            const cache = await caches.open(CACHE_NAME);
            cache.put(request, response.clone());
        }
        return response;
    } catch {
        return caches.match(OFFLINE_URL) || new Response('Offline', { status: 503 });
    }
}

// ── Push Notifications (future) ───────────────────────────────────────────────
self.addEventListener('push', (event) => {
    if (!event.data) return;
    const data = event.data.json();
    self.registration.showNotification(data.title || 'LinkClean', {
        body: data.body || '',
        icon: '/icons/icon-192.png',
        badge: '/icons/icon-96.png',
    });
});
