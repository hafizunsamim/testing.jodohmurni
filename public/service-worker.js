const CACHE_NAME = "jodohmurni-v1";

const urlsToCache = [
    "/",
    "/offline",
];

// INSTALL
self.addEventListener('install', (event) => {
    console.log('[SW] Installed');

    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(urlsToCache);
        })
    );

    self.skipWaiting();
});

// ACTIVATE
self.addEventListener('activate', (event) => {
    console.log('[SW] Activated');

    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        })
    );

    return self.clients.claim();
});

// FETCH (penting untuk elak 404 + offline)
self.addEventListener('fetch', (event) => {
    event.respondWith(
        fetch(event.request)
            .then((response) => {
                return response;
            })
            .catch(() => {
                return caches.match(event.request)
                    .then((res) => {
                        return res || caches.match('/offline');
                    });
            })
    );
});

// PUSH NOTIFICATION (kekalkan code kau)
self.addEventListener('push', function (event) {
    console.log('[SW] Push received:', event);

    let data = {};
    if (event.data) {
        try {
            data = event.data.json();
        } catch (e) {
            data = { title: 'Mesej baru', body: event.data.text() };
        }
    }

    const title = data.title || 'Mesej baru';
    const options = {
        body: data.body || '',
        data: {
            url: data.url || '/dashboard',
        },
        icon: '/icons/icon-192.png', // guna icon PWA
        badge: '/icons/icon-192.png'
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// CLICK NOTIFICATION
self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || '/dashboard';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true })
            .then(windowClients => {
                for (let client of windowClients) {
                    if (client.url.includes(url) && 'focus' in client) {
                        return client.focus();
                    }
                }
                if (clients.openWindow) {
                    return clients.openWindow(url);
                }
            })
    );
});