const cacheName = 'adetto-pos-shell-v2';
const shell = ['offline.html', 'offline.js', 'offline.css', 'site.css', 'offline.webmanifest', 'offline-icon.svg']
    .map(file => new URL(file, self.registration.scope).href);

self.addEventListener('install', event => {
    event.waitUntil(caches.open(cacheName).then(cache => cache.addAll(shell)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', event => {
    event.waitUntil(caches.keys().then(keys => Promise.all(keys.filter(key => key.startsWith('adetto-pos-shell-') && key !== cacheName)
        .map(key => caches.delete(key)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', event => {
    if (event.request.method !== 'GET' || !shell.includes(event.request.url)) return;
    event.respondWith(caches.open(cacheName).then(cache => cache.match(event.request)).then(hit => hit || fetch(event.request)));
});
