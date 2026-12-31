// Retire the old offline shell. Never delete IndexedDB: unresolved sales need review.
self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(caches.keys()
    .then(keys => Promise.all(keys.filter(key => key.startsWith('adetto-pos-shell-')).map(key => caches.delete(key))))
    .then(() => self.clients.claim())
    .then(() => self.clients.matchAll({type: 'window', includeUncontrolled: true}))
    .then(clients => Promise.all(clients.filter(client => new URL(client.url).pathname === '/pos/offline.html')
        .map(client => client.navigate('/pos/offline.html'))))));
self.addEventListener('fetch', event => {
    if (event.request.method === 'GET' && event.request.url.endsWith('/pos/offline.html')) {
        event.respondWith(fetch(event.request, {cache: 'no-store'}).catch(() => new Response(
            '<h1>Server ishlamayapti</h1><p>Oflayn savdo yopilgan. Yangi savdo yozmang; mahalliy navbatni o‘chirmang.</p>',
            {headers: {'Content-Type': 'text/html; charset=utf-8'}}
        )));
    }
});
