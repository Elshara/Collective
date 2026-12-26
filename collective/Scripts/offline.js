// Lists the pages that the device has kept, on the page that is shown without a connection.
const box = document.getElementById('kept');
const again = document.getElementById('again');
again.addEventListener('click', event => { event.preventDefault(); location.reload(); });
window.addEventListener('online', () => location.reload());
const kept = await caches.open('pages');
for (const request of (await kept.keys()).reverse()) {
  const reply = await kept.match(request);
  const title = (await reply.clone().text()).match(/<title>([^<]*)/)?.[1];
  const link = document.createElement('a');
  link.href = request.url;
  link.textContent = new DOMParser().parseFromString(title ?? '', 'text/html').body.textContent || new URL(request.url).pathname;
  const row = document.createElement('li');
  row.append(link);
  box.querySelector('ul').append(row);
  box.hidden = false;
}
