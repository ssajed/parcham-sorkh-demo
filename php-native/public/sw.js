'use strict';

const CACHE_NAME = 'parcham-sorkh-static-v14';
const STATIC_ASSETS = [
    './assets/css/home.css',
    './assets/css/request-create.css',
    './assets/css/requests-list.css',
    './assets/js/request-create.js',
    './assets/js/fa-date-time.js',
    './assets/js/jalali-date-picker.js',
    './assets/js/time-picker.js',
    './assets/js/requests-list.js',
    './assets/css/helper-requests.css',
    './assets/js/helper-requests.js',
    './assets/icons/icon.svg',
    './offline.html'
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
            .then(keys => Promise.all(keys.filter(key => key !== CACHE_NAME).map(key => caches.delete(key))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);

    if (request.method !== 'GET' || url.origin !== self.location.origin) return;

    // Never cache authenticated pages, form submissions, or personal request data.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('./offline.html'))
        );
        return;
    }

    const allowed = STATIC_ASSETS.some(asset => new URL(asset, self.registration.scope).href === url.href);
    if (!allowed) return;

    event.respondWith(
        caches.match(request).then(cached => cached || fetch(request).then(response => {
            if (response.ok) {
                const copy = response.clone();
                caches.open(CACHE_NAME).then(cache => cache.put(request, copy));
            }
            return response;
        }))
    );
});