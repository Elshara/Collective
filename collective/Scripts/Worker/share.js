// Takes what other programs share with the installed app. Files wait on the device until the form is open.
self.addEventListener('fetch', event => {
  if (event.request.method !== 'POST' || new URL(event.request.url).pathname !== '/take') return;
  event.respondWith((async () => {
    const sent = await event.request.formData();
    const files = sent.getAll('files').filter(file => file.size);
    const cache = await caches.open('taken');
    for (const old of await cache.keys()) await cache.delete(old);
    for (const [n, file] of files.entries()) await cache.put(`/taken/${n}`, new Response(file, { headers: { 'Content-Type': file.type, 'X-Name': encodeURIComponent(file.name) } }));
    const query = new URLSearchParams();
    for (const name of ['title', 'text', 'url']) if (sent.get(name)) query.set(name, sent.get(name));
    if (files.length) query.set('files', files.length);
    return Response.redirect(`/take?${query}`, 303);
  })());
});
