importScripts('https://www.gstatic.com/firebasejs/13.5.1/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/13.5.1/firebase-messaging-compat.js');

firebase.initializeApp({
    apiKey: 'AIzaSyAOTtHfgKXBCsKv79EQrj7wQ_FxS0yAoQ0',
    authDomain: 'ejarku.firebaseapp.com',
    projectId: 'ejarku',
    storageBucket: 'ejarku.firebasestorage.app',
    messagingSenderId: '1075937998044',
    appId: '1:1075937998044:web:0e9d2dfd94ba877a4ab019',
    measurementId: 'G-E7FPQ307J5',
});

const messaging = firebase.messaging();

function sanitizeTargetUrl(raw) {
    if (typeof raw !== 'string') {
        return new URL('/notifications', self.location.origin).href;
    }

    const trimmed = raw.trim();
    if (
        !trimmed.startsWith('/')
        || trimmed.startsWith('//')
        || trimmed.includes('\\')
        || /[\x00-\x1F\x7F]/.test(trimmed)
    ) {
        return new URL('/notifications', self.location.origin).href;
    }

    try {
        const parsed = new URL(trimmed, self.location.origin);
        if (parsed.origin !== self.location.origin) {
            return new URL('/notifications', self.location.origin).href;
        }
        return parsed.href;
    } catch {
        return new URL('/notifications', self.location.origin).href;
    }
}

messaging.onBackgroundMessage((payload) => {
    // When FCM includes a notification object, Firebase auto-displays it; only display manually for data-only messages
    if (payload?.notification) {
        return;
    }

    const data = payload?.data || {};
    const title = data.title || 'إشعار جديد من إيجاركو';
    const body = data.body || '';
    const targetUrl = sanitizeTargetUrl(data.target_url);
    const tag = data.related_id ? `${data.type || 'notif'}_${data.related_id}` : (data.type || 'ejarku_notif');

    return self.registration.showNotification(title, {
        body,
        icon: '/images/logo.webp',
        badge: '/images/logo.webp',
        dir: 'rtl',
        lang: 'ar',
        tag,
        data: { target_url: targetUrl },
    });
});

self.addEventListener('notificationclick', (event) => {
    const data = event.notification?.data || {};
    // Only handle custom data-only notifications here; FCM auto-displayed notifications already use fcm_options.link
    if (data.FCM_MSG) {
        return;
    }

    event.notification.close();
    const targetUrl = sanitizeTargetUrl(data.target_url);

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            for (const client of windowClients) {
                try {
                    if (new URL(client.url).origin === self.location.origin && 'focus' in client) {
                        return client.navigate(targetUrl).then((navigated) => (navigated || client).focus()).catch(() => client.focus());
                    }
                } catch {
                    // Skip clients with invalid URLs
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
            return undefined;
        })
    );
});
