/* Service Worker PWA — Directorio Chincha */
'use strict';

const SW_VERSION = '1.0.2';
const STATIC_CACHE = 'chincha-static-' + SW_VERSION;

const STATIC_DEST = /\.(?:css|js|woff2?|ttf|eot|png|jpe?g|webp|gif|svg|ico)(?:\?|$)/i;

function shouldBypass(url, request) {
  if (request.method !== 'GET') return true;
  if (url.origin !== self.location.origin) return true;
  if (url.pathname.startsWith('/admin')) return true;
  if (url.pathname.startsWith('/models/')) return true;
  if (url.pathname.startsWith('/pwa/icon.php')) return true;
  if (url.pathname.startsWith('/img/pwa/icon-')) return true;
  if (url.pathname.endsWith('.php') && !STATIC_DEST.test(url.pathname)) return true;
  return false;
}

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) =>
      cache.addAll(['/manifest.php']).catch(() => undefined)
    )
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key.startsWith('chincha-static-') && key !== STATIC_CACHE)
          .map((key) => caches.delete(key))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const request = event.request;
  const url = new URL(request.url);

  if (shouldBypass(url, request)) return;

  if (!STATIC_DEST.test(url.pathname)) return;

  event.respondWith(
    caches.open(STATIC_CACHE).then(async (cache) => {
      const cached = await cache.match(request);
      const network = fetch(request)
        .then((response) => {
          if (response && response.ok) {
            cache.put(request, response.clone());
          }
          return response;
        })
        .catch(() => cached);

      return cached || network;
    })
  );
});
