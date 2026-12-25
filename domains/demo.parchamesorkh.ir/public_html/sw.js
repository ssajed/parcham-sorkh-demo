'use strict';

const CACHE_NAME = 'parcham-sorkh-app-v22';

const STATIC_ASSETS = [
    '/manifest.webmanifest',
    '/offline.html',
    '/assets/css/app-shell.css',
    '/assets/css/home.css',
    '/assets/css/auth.css',
    '/assets/css/admin.css',
    '/assets/css/request-create.css',
    '/assets/css/requests-list.css',
    '/assets/css/helper-requests.css',
    '/assets/js/app-shell.js',
    '/assets/js/admin.js',
    '/assets/js/request-create.js',
    '/assets/js/fa-date-time.js',
    '/assets/js/jalali-date-picker.js',
    '/assets/js/time-picker.js',
    '/assets/js/requests-list.js',
    '/assets/js/helper-requests.js',
    '/assets/icons/icon.svg',
    '/assets/images/parcham-sorkh-logo.svg',
    '/assets/fonts/Vazirmatn-Regular.ttf',
    '/assets/fonts/Vazirmatn-Medium.ttf',
    '/assets/fonts/Vazirmatn-Bold.ttf',
    '/assets/fonts/Vazirmatn-SemiBold.ttf',
    '/assets/fonts/Vazirmatn-ExtraBold.ttf'
];

self.addEventListener('install', event => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then(cache => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', event => {
    event.waitUntil(
        caches.keys()
            .then(keys => Promise.all(
                keys
                    .filter(key => key.startsWith('parcham-sorkh-') && key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    if (!STATIC_ASSETS.includes(url.pathname)) {
        return;
    }

    event.respondWith(
        caches.match(request).then(cached => {
            if (cached) {
                return cached;
            }

            return fetch(request).then(response => {
                if (!response.ok) {
                    return response;
                }

                // Clone immediately, before any asynchronous cache operation.
                const responseForCache = response.clone();

                return caches.open(CACHE_NAME)
                    .then(cache => cache.put(request, responseForCache))
                    .then(() => response)
                    .catch(() => response);
            });
        })
    );
});
