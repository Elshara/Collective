// Shows notices that arrive while the network is not open, and opens what they are about.
self.addEventListener('push', event => {
  const { title = '', text = '', url = '/notices', icon, tag, count } = event.data?.json() ?? {};
  event.waitUntil(Promise.all([
    self.registration.showNotification(title, { body: text, icon, badge: '/icon?size=96&badge=1', tag, renotify: Boolean(tag), data: { url } }),
    self.navigator.setAppBadge?.(count || undefined).catch(() => {}),
  ]));
});

self.addEventListener('notificationclick', event => {
  event.notification.close();
  const address = new URL(event.notification.data?.url ?? '/', location.origin).href;
  event.waitUntil((async () => {
    for (const page of await self.clients.matchAll({ type: 'window', includeUncontrolled: true })) {
      if (!('focus' in page)) continue;
      await page.focus();
      try { await page.navigate(address); return; } catch { break; }
    }
    await self.clients.openWindow(address);
  })());
});

// The browser may exchange the address to which notices are sent
self.addEventListener('pushsubscriptionchange', event => event.waitUntil((async () => {
  const key = event.oldSubscription?.options.applicationServerKey;
  const fresh = event.newSubscription ?? (key && await self.registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: key }));
  if (!fresh) return;
  const { endpoint, keys } = fresh.toJSON();
  await fetch('/do/add_device', { method: 'POST', body: new URLSearchParams({ endpoint, ...keys }), headers: { Accept: 'application/json' } });
})()));
