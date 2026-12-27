// Keeps the styles, scripts and icons of the program: their addresses change with every version, so they never get old.
self.addEventListener('install', event => event.waitUntil(caches.open(`files ${version}`).then(cache => cache.addAll([offline, `/collective/${version}/Scripts/offline.js`].map(address => new Request(address, { cache: 'reload' })))).then(() => self.skipWaiting())));

self.addEventListener('activate', event => event.waitUntil((async () => {
  for (const name of await caches.keys()) if (name.startsWith('files ') && name !== `files ${version}`) await caches.delete(name);
  await caches.delete('pages'); // they belong to the version before
  await self.registration.navigationPreload?.enable();
  await self.clients.claim();
})()));

self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);
  if (event.request.method !== 'GET' || url.origin !== location.origin || !/^\/collective\/[0-9a-f]{8}\//.test(url.pathname)) return;
  event.respondWith((async () => {
    const cache = await caches.open(`files ${version}`);
    const kept = await cache.match(event.request);
    if (kept) return kept;
    const reply = await fetch(event.request);
    if (reply.ok && url.pathname.startsWith(`/collective/${version}/`)) cache.put(event.request, reply.clone());
    return reply;
  })());
});
