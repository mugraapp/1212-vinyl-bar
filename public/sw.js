// Service worker for the 1212 admin app: shows phone notifications and
// opens the right page when one is tapped. No offline caching on purpose.

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data?.text() };
    }

    const options = {
        body: data.body || '',
        icon: '/images/app-icon-192.png',
        badge: '/images/app-badge.png',
        data: { url: data.url || '/admin' },
    };
    if (data.tag) {
        options.tag = data.tag;
        options.renotify = true;
    }

    event.waitUntil(self.registration.showNotification(data.title || '1212 Vinyl Bar', options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/admin', self.location.origin).href;

    event.waitUntil((async () => {
        const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        for (const client of windows) {
            if (new URL(client.url).origin === self.location.origin && 'focus' in client) {
                await client.focus();
                if ('navigate' in client) return client.navigate(url);
                return;
            }
        }
        return self.clients.openWindow(url);
    })());
});
