// Asks the server: gives the answer as an object, or as text. Whoever has been signed out is taken to the sign-in page.
//
//     await load('/do/like', { body: new FormData(form) })    await load('/do/share?about=25&part=1', { as: 'text' })
import t from './t.js';

export default async function load(address, { body = null, as = 'json', signal = null, isQuiet = false } = {}) {
  let reply;
  try {
    reply = await fetch(address, { method: body ? 'POST' : 'GET', body, signal, headers: { Accept: as === 'json' ? 'application/json' : 'text/html' } });
  } catch (error) {
    if (error.name !== 'AbortError' && !isQuiet) (await import('./tell.js')).default(t('There is no connection. Please try again.'), { bad: true });
    throw error;
  }
  // The program has been renewed since this page was opened
  const version = reply.headers.get('X-Version');
  if (version && document.body.dataset.version && version !== document.body.dataset.version) (await import('./renew.js')).default(isQuiet);
  if (reply.status === 401 && !isQuiet) {
    location.href = '/sign-in?go=' + encodeURIComponent(location.pathname + location.search);
    throw new Error('Signed out');
  }
  if (as === 'json') return reply.json();
  if (!reply.ok) throw Object.assign(new Error(`${address}: ${reply.status}`), { status: reply.status, html: await reply.text() });
  return reply.text();
}
