// Kallimna Pro service worker: receives Web Push events and shows a
// browser notification. This is the browser Push API (a push service
// demo), not native FCM/APNs — see part 13.
self.addEventListener('push', function (event) {
    let data = { title: 'Kallimna', body: 'New message' };

    if (event.data) {
        try {
            data = Object.assign(data, event.data.json());
        } catch (e) {
            data.body = event.data.text();
        }
    }

    event.waitUntil(
        self.registration.showNotification(data.title, {
            body: data.body,
            icon: '/icon-192.png',
            badge: '/icon-192.png',
            data: { url: data.url || '/' },
        })
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    event.waitUntil(
        clients.openWindow(event.notification.data.url || '/')
    );
});
