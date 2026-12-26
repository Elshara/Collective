// Puts the files that another program has shared into the form.
export default async function taken(form) {
  const cache = await caches.open('taken');
  const files = [];
  for (const request of await cache.keys()) {
    const reply = await cache.match(request);
    files.push(new File([await reply.blob()], decodeURIComponent(reply.headers.get('X-Name') ?? 'file'), { type: reply.headers.get('Content-Type') ?? '' }));
    await cache.delete(request);
  }
  const box = form.querySelector('[data-does~="files"]');
  for (let i = 0; i < 40 && !box?.takeFiles; i++) await new Promise(done => setTimeout(done, 100));
  if (files.length) box?.takeFiles?.(files);
}
