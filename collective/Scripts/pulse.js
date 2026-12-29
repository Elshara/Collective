// Notices when something new has happened: a tiny file on the server changes, and only then the page asks for what is new.
import load from './load.js';
import make from './make.js';
import refresh from './refresh.js';
import t from './t.js';
import wake from './wake.js';

export default function pulse(element) {
  const kind = element.dataset.for;
  const seconds = kind === 'chat' ? 3 : 20;
  let last = null;
  let misses = 0;
  const chat = async () => {
    const page = new DOMParser().parseFromString(await load(location.href, { as: 'text', isQuiet: true }), 'text/html');
    const fresh = page.getElementById(element.id);
    const isAtEnd = element.scrollHeight - element.scrollTop - element.clientHeight < 80;
    for (const row of fresh?.children ?? []) {
      const id = row.querySelector('[data-idea]')?.id;
      if (!id || document.getElementById(id)) continue;
      const own = document.importNode(row, true);
      element.append(own);
      wake(own);
    }
    if (isAtEnd) element.scrollTop = element.scrollHeight;
  };
  const counts = async () => {
    const answer = await load('/part/counts', { isQuiet: true });
    for (const badge of document.querySelectorAll('[data-counts]')) { const n = badge.dataset.counts.split(' ').reduce((sum, name) => sum + (answer[name] ?? 0), 0); badge.textContent = n || ''; badge.hidden = !n; }
    document.title = document.title.replace(/^\(\d+\) /, '');
    const all = answer.all ?? 0;
    if (all) document.title = `(${all}) ${document.title}`;
    navigator.setAppBadge?.(all || undefined).catch(() => {});
    return answer;
  };
  const show = {
    chat,
    page: () => refresh(),
    counts,
    feed: () => { if (!element.firstChild) element.append(make('button', { type: 'button', class: 'main-button small-button new-ideas', onclick: async () => { await refresh(); scrollTo({ top: 0 }); } }, t('Something new'))); },
  }[kind];
  const listen = async () => {
    if (!element.isConnected) return;
    if (!document.hidden) {
      try {
        const reply = await fetch(`/files/pulse/${element.dataset.beat}.txt`, { cache: 'no-store' });
        const beat = reply.ok ? await reply.text() : '';
        if (last !== null && beat !== last) await show?.();
        last = beat;
        misses = 0;
      } catch { misses++; }
    }
    setTimeout(listen, seconds * 1000 * Math.min(8, 1 + misses));
  };
  if (kind === 'chat') element.scrollTop = element.scrollHeight;
  // Whoever comes back to a page that was in the background sees at once what is new, a new version of the program as well
  let looked = Date.now();
  if (kind === 'counts') document.addEventListener('visibilitychange', () => { if (!document.hidden && element.isConnected && Date.now() - looked > 60000) { looked = Date.now(); counts().catch(() => {}); } });
  document.addEventListener('visibilitychange', () => { if (!document.hidden && element.isConnected && last !== null) show && fetch(`/files/pulse/${element.dataset.beat}.txt`, { cache: 'no-store' }).then(reply => reply.text()).then(beat => { if (beat !== last) { last = beat; show(); } }).catch(() => {}); });
  listen();
}
