// MedCore ERP Service Worker
// Version: 1.0.0

const CACHE_NAME = 'medcore-erp-v1.0.0';
const STATIC_CACHE = `${CACHE_NAME}-static`;
const RUNTIME_CACHE = `${CACHE_NAME}-runtime`;
const API_CACHE = `${CACHE_NAME}-api`;

// Assets to precache on install
const PRECACHE_URLS = [
  '/',
  '/manifest.json',
  '/icons/icon.svg',
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/apple-touch-icon.png',
];

// Install event - precache critical assets
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(STATIC_CACHE)
      .then((cache) => cache.addAll(PRECACHE_URLS).catch(() => {}))
      .then(() => self.skipWaiting())
  );
});

// Activate event - clean up old caches
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys
          .filter((key) => !key.startsWith(CACHE_NAME))
          .map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

// Helper: determine cache strategy
function getCacheStrategy(url) {
  const { pathname } = new URL(url);
  // Never cache auth, mutations, or Next.js internal paths
  if (
    pathname.startsWith('/api/auth') ||
    pathname.startsWith('/api/audit') ||
    pathname.includes('_next/webpack-hmr') ||
    pathname.startsWith('/_next/data')
  ) {
    return 'network-only';
  }
  // API GET requests - network-first with cache fallback
  if (pathname.startsWith('/api/')) {
    return 'network-first-api';
  }
  // Static assets - cache-first
  if (
    pathname.match(/\.(js|css|woff2?|ttf|eot|png|jpg|jpeg|gif|svg|webp|avif|ico)$/) ||
    pathname.startsWith('/_next/static/')
  ) {
    return 'cache-first';
  }
  // Navigation requests - network-first
  if (pathname === '/' || pathname.startsWith('/?')) {
    return 'network-first';
  }
  return 'network-only';
}

// Fetch event
self.addEventListener('fetch', (event) => {
  const { request } = event;

  // Only handle GET requests
  if (request.method !== 'GET') return;

  // Skip cross-origin requests
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;

  const strategy = getCacheStrategy(request.url);

  if (strategy === 'network-only') {
    return; // Let the browser handle it
  }

  if (strategy === 'cache-first') {
    event.respondWith(
      caches.match(request).then((cached) => {
        if (cached) {
          // Update cache in background
          fetch(request).then((res) => {
            if (res && res.status === 200) {
              const clone = res.clone();
              caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone));
            }
          }).catch(() => {});
          return cached;
        }
        return fetch(request).then((res) => {
          if (res && res.status === 200) {
            const clone = res.clone();
            caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone));
          }
          return res;
        });
      })
    );
    return;
  }

  if (strategy === 'network-first' || strategy === 'network-first-api') {
    const cacheName = strategy === 'network-first-api' ? API_CACHE : RUNTIME_CACHE;
    const timeout = strategy === 'network-first-api' ? 3000 : 5000;

    event.respondWith(
      Promise.race([
        fetch(request)
          .then((res) => {
            if (res && res.status === 200) {
              const clone = res.clone();
              caches.open(cacheName).then((cache) => cache.put(request, clone));
            }
            return res;
          })
          .catch(() => caches.match(request).then((c) => c || new Response('Offline', { status: 503 }))),
        new Promise((resolve) => {
          setTimeout(() => {
            caches.match(request).then((cached) => {
              if (cached) resolve(cached);
            });
          }, timeout);
        })
      ])
    );
  }
});

// Handle messages from the page
self.addEventListener('message', (event) => {
  if (event.data && event.data.type === 'SKIP_WAITING') {
    self.skipWaiting();
  }
  if (event.data && event.data.type === 'GET_VERSION') {
    event.ports[0].postMessage({ version: CACHE_NAME });
  }
});

// Background sync for offline actions
self.addEventListener('sync', (event) => {
  if (event.tag === 'medcore-sync') {
    event.waitUntil(
      self.clients.matchAll().then((clients) => {
        clients.forEach((client) => {
          client.postMessage({ type: 'BACKGROUND_SYNC' });
        });
      })
    );
  }
});

// Push notifications
self.addEventListener('push', (event) => {
  let data = { title: 'MedCore ERP', body: 'New notification' };
  try {
    if (event.data) data = event.data.json();
  } catch (e) {
    if (event.data) data.body = event.data.text();
  }

  const options = {
    body: data.body,
    icon: '/icons/icon-192.png',
    badge: '/icons/icon-192.png',
    vibrate: [100, 50, 100],
    data: { url: data.url || '/' },
    actions: [
      { action: 'open', title: 'Open' },
      { action: 'dismiss', title: 'Dismiss' },
    ],
  };

  event.waitUntil(self.registration.showNotification(data.title, options));
});

// Notification click
self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  if (event.action === 'dismiss') return;

  const urlToOpen = event.notification.data?.url || '/';

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
      // Focus existing window if found
      for (const client of clients) {
        if (client.url.includes(urlToOpen) && 'focus' in client) {
          return client.focus();
        }
      }
      // Open new window
      if (self.clients.openWindow) {
        return self.clients.openWindow(urlToOpen);
      }
    })
  );
});
