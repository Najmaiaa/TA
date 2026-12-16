// Service Worker for Lovra PWA
const CACHE_NAME = 'lovra-cache-v9';
const ASSETS_TO_CACHE = [
  './Index.php',
  './login.php',
  './manifest.json',
  './assets/css/style.css?v=20261129',
  './assets/img/LOVRA%20logo.png?v=20261129',
  './assets/js/config.js',
  './assets/js/api.js',
  './assets/js/auth.js',
  './assets/js/chart-utils.js',
  './assets/js/dashboard.js',
  './assets/js/monitoring.js',
  './assets/js/history.js',
  './assets/js/alerts.js',
  './assets/js/settings.js',
  './assets/js/account.js',
  './assets/js/navigation.js',
  './assets/js/app.js'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(ASSETS_TO_CACHE))
  );
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    )
  );
  self.clients.claim();
});

self.addEventListener('fetch', (event) => {
  if (event.request.method !== 'GET') return;
  // Network first with cache fallback
  event.respondWith(
    fetch(event.request)
      .then((networkResponse) => {
        return networkResponse;
      })
      .catch(() => caches.match(event.request))
  );
});
