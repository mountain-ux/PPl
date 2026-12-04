/**
 * Service Worker TAMUIN PWA
 * Menyimpan cache aset statis dan halaman Kiosk agar tetap dapat dibuka saat koneksi terputus,
 * sambil mengecualikan seluruh endpoint API Kiosk dan rute Admin (/admin/) dari cache.
 */
const CACHE_NAME = 'tamuin-pwa-v2';
const PRECACHE_URLS = [
    '/kiosk',
    '/manifest.json',
    '/js/kiosk-app.js',
    'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js',
    'https://cdn.tailwindcss.com'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return Promise.allSettled(
                PRECACHE_URLS.map((url) => cache.add(url).catch(() => null))
            );
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            )
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    const url = new URL(req.url);

    // Jangan pernah cache request non-GET, API sinkronisasi Kiosk, atau rute Admin (Dashboard polling & Laporan)
    if (
        req.method !== 'GET' ||
        url.pathname.startsWith('/kiosk/api/') ||
        url.pathname.startsWith('/admin/')
    ) {
        return;
    }

    event.respondWith(
        fetch(req)
            .then((networkResp) => {
                if (networkResp && networkResp.status === 200) {
                    const respClone = networkResp.clone();
                    caches.open(CACHE_NAME).then((cache) => cache.put(req, respClone));
                }
                return networkResp;
            })
            .catch(() => {
                return caches.match(req).then((cachedResp) => {
                    if (cachedResp) {
                        return cachedResp;
                    }
                    if (req.mode === 'navigate') {
                        return caches.match('/kiosk');
                    }
                });
            })
    );
});
