import { cleanupOutdatedCaches, precacheAndRoute } from 'workbox-precaching';
import { registerRoute } from 'workbox-routing';
import { CacheFirst, NetworkFirst } from 'workbox-strategies';
import { ExpirationPlugin } from 'workbox-expiration';

const OFFLINE_URL = '/offline';
const OFFLINE_CACHE = 'offline-fallback';

cleanupOutdatedCaches();
precacheAndRoute(self.__WB_MANIFEST);

// Simpan halaman offline saat instalasi agar tetap bisa dibuka tanpa jaringan.
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(OFFLINE_CACHE)
            .then((cache) => cache.add(new Request(OFFLINE_URL, { cache: 'reload' })))
            .catch(() => undefined),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

// Aset statis hasil build: cache-first.
registerRoute(
    ({ request, sameOrigin }) =>
        sameOrigin && ['style', 'script', 'font', 'image'].includes(request.destination),
    new CacheFirst({
        cacheName: 'static-assets',
        plugins: [
            new ExpirationPlugin({
                maxEntries: 200,
                maxAgeSeconds: 60 * 60 * 24 * 30,
            }),
        ],
    }),
);

// Font eksternal (fonts.bunny.net): cache-first.
registerRoute(
    ({ url }) => url.origin === 'https://fonts.bunny.net',
    new CacheFirst({
        cacheName: 'external-fonts',
        plugins: [
            new ExpirationPlugin({
                maxEntries: 20,
                maxAgeSeconds: 60 * 60 * 24 * 365,
            }),
        ],
    }),
);

// Halaman offline yang sudah tersimpan saat instalasi service worker.
const offlineResponse = async () => {
    const cached = await caches.match(OFFLINE_URL, { ignoreSearch: true });

    return cached ?? Response.error();
};

// Katalog publik: network-first dengan cadangan cache.
const publicCatalogStrategy = new NetworkFirst({
    cacheName: 'public-catalog',
    networkTimeoutSeconds: 4,
    plugins: [
        new ExpirationPlugin({
            maxEntries: 20,
            maxAgeSeconds: 60 * 60 * 24 * 7,
        }),
    ],
});

registerRoute(
    ({ request, url, sameOrigin }) =>
        sameOrigin && request.mode === 'navigate' && url.pathname === '/',
    async (options) => {
        try {
            return await publicCatalogStrategy.handle(options);
        } catch (error) {
            return offlineResponse();
        }
    },
);

// Navigasi lain (admin, portal, halaman publik lain): selalu ambil data terbaru.
// Transaksi tidak dijalankan offline; saat jaringan putus tampilkan halaman offline.
registerRoute(
    ({ request }) => request.mode === 'navigate',
    async ({ event }) => {
        try {
            return await fetch(event.request);
        } catch (error) {
            return offlineResponse();
        }
    },
);
