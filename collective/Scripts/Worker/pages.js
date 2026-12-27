// Pages come from the network. The last thirty are kept, and shown when there is no connection; signing out forgets them.
self.addEventListener('fetch', event => {
  if (event.request.mode !== 'navigate' || event.request.method !== 'GET') return;
  event.respondWith((async () => {
    try {
      const reply = await event.preloadResponse?.catch(() => null) || await fetch(event.request);
      if (reply.ok && !reply.redirected && /^text\/html/.test(reply.headers.get('Content-Type') ?? '') && !/\/(do|settings|manage|sign-|api)/.test(new URL(event.request.url).pathname)) {
        const cache = await caches.open('pages');
        await cache.delete(event.request);
        await cache.put(event.request, reply.clone());
        for (const old of (await cache.keys()).slice(0, -30)) await cache.delete(old);
      }
      return reply;
    } catch {
      return await (await caches.open('pages')).match(event.request) ?? await caches.match(offline) ?? Response.error();
    }
  })());
});

self.addEventListener('message', event => { if (event.data === 'forget') event.waitUntil(caches.delete('pages')); });
