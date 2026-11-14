// ============================================================
// Service Worker — Estética Carolina Mora (PWA Offline & Push)
// ============================================================
'use strict';

const CACHE_NAME = 'carolina-mora-v2';
const BROADCAST_CHANNEL = 'sync-channel';

// ------------------------------------------------------------
// 1. Ciclo de Vida: Instalación y Activación Inmediata
// ------------------------------------------------------------
self.addEventListener('install', (event) => {
    // Forzar activación inmediata sin esperar a que las pestañas previas se cierren
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    // Tomar control inmediato de todas las pestañas y clientes abiertos
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        return caches.delete(cache);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

// ------------------------------------------------------------
// 2. Manejo de Notificaciones Push Remotas (Web Push API)
// ------------------------------------------------------------
self.addEventListener('push', (event) => {
    let payload = {};
    if (event.data) {
        try {
            payload = event.data.json();
        } catch (e) {
            payload = { body: event.data.text() };
        }
    }

    const title = payload.title || 'Carolina Mora Estética';
    const options = {
        body: payload.body || 'Tienes una nueva actualización en tu cita.',
        icon: payload.icon || '/CarolinaMoraEstetica/public/favicon.ico',
        badge: payload.badge || '/CarolinaMoraEstetica/public/favicon.ico',
        tag: payload.tag || 'appointment-notification',
        renotify: payload.renotify !== false,
        vibrate: payload.vibrate || [100, 50, 100],
        data: {
            url: payload.url || '/CarolinaMoraEstetica/app/mis-citas',
            appointmentId: payload.appointment_id || null,
            timestamp: Date.now()
        }
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// ------------------------------------------------------------
// 3. Manejo de Clics en Notificaciones (Deep-Linking)
// ------------------------------------------------------------
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    const targetUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/CarolinaMoraEstetica/app/mis-citas';

    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            // Si ya hay una ventana abierta con la PWA, enfocarla y navegar a la sección
            for (const client of clientList) {
                if ('focus' in client) {
                    if (client.url && client.url.includes('/CarolinaMoraEstetica')) {
                        client.navigate(targetUrl);
                        return client.focus();
                    }
                }
            }
            // Si no hay ventana abierta, abrir una nueva
            if (self.clients.openWindow) {
                return self.clients.openWindow(targetUrl);
            }
        })
    );
});

// ------------------------------------------------------------
// 4. Mensajes desde el Hilo Principal (Notificaciones Locales)
// ------------------------------------------------------------
self.addEventListener('message', (event) => {
    if (!event.data) return;

    if (event.data.type === 'SHOW_NOTIFICATION') {
        const { title, options } = event.data;
        self.registration.showNotification(title || 'Carolina Mora Estética', options || {});
    }
});
