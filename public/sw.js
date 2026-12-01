/**
 * e-CCA Progressive Web App (PWA) Service Worker
 * Handles Web Push notifications and notification click navigation
 * for Android Chrome, Desktop, and iOS 16.4+ Home Screen Web Apps.
 */

self.addEventListener('install', function (event) {
    self.skipWaiting();
});

self.addEventListener('activate', function (event) {
    event.waitUntil(self.clients.claim());
});

// Pass-through fetch listener satisfying Chromium PWA installability requirements
self.addEventListener('fetch', function (event) {
    if (event.request.method !== 'GET') {
        return;
    }
    event.respondWith(
        fetch(event.request).catch(function () {
            // Return offline response or let standard rejection occur
            return caches.match(event.request);
        })
    );
});

self.addEventListener('push', function (event) {
    if (!(self.Notification && self.Notification.permission === 'granted')) {
        return;
    }

    let payload = {
        title: 'e-CCA Portal',
        body: 'You have a new school notification. Tap to open the portal.',
        icon: '/images/icons/icon-192x192.png',
        badge: '/images/icons/icon-192x192.png',
        data: {
            url: '/'
        }
    };

    if (event.data) {
        try {
            const parsed = event.data.json();
            payload = {
                title: parsed.title || payload.title,
                body: parsed.body || payload.body,
                icon: parsed.icon || payload.icon,
                badge: parsed.badge || payload.badge,
                tag: parsed.tag || ('cca-push-' + Date.now()),
                renotify: true,
                data: {
                    url: (parsed.data && parsed.data.url) ? parsed.data.url : (parsed.url || '/')
                },
                actions: parsed.actions || []
            };
        } catch (err) {
            payload.body = event.data.text() || payload.body;
        }
    }

    const options = {
        body: payload.body,
        icon: payload.icon,
        badge: payload.badge,
        tag: payload.tag || 'cca-notification',
        renotify: Boolean(payload.renotify),
        data: payload.data,
        actions: payload.actions || [],
        vibrate: [150, 75, 150]
    };

    event.waitUntil(
        self.registration.showNotification(payload.title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();

    const rawUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/';

    const targetUrl = new URL(rawUrl, self.location.origin).href;

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            // 1. If a window with the exact or same-origin URL is already open, focus and navigate it
            for (let i = 0; i < clientList.length; i++) {
                const client = clientList[i];
                if (client.url.startsWith(self.location.origin) && 'focus' in client) {
                    if ('navigate' in client && client.url !== targetUrl) {
                        return client.navigate(targetUrl).then(function (navigatedClient) {
                            return navigatedClient ? navigatedClient.focus() : client.focus();
                        }).catch(function () {
                            return client.focus();
                        });
                    }
                    return client.focus();
                }
            }

            // 2. Otherwise open a new window/tab
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});

