// Fetches the page once more and shows what is new, without moving the page or the keyboard, and without touching what
// somebody is writing.
//
//     await refresh()    await refresh('/photos?sort=best', '[data-list=list]')
import load from './load.js';
import stay from './stay.js';
import wake from './wake.js';

export default async function refresh(address = location.href, part = '#main') {
  let page;
  try { page = new DOMParser().parseFromString(await load(address, { as: 'text' }), 'text/html'); } catch { return; }
  const main = document.querySelector('#main');
  const parts = part === '#main' && main?.querySelector('form.is-touched') ? [...main.querySelectorAll('[data-list], [data-idea] > .doings')].map(one => (one.dataset.list ? `[data-list="${one.dataset.list}"]` : `[data-doings="${one.dataset.doings}"]`)) : [part];
  for (const where of [...parts, '.top-ways', '.side', '.beside']) {
    const fresh = page.querySelector(where);
    const old = document.querySelector(where);
    if (!old || old.matches(':popover-open')) continue;
    if (!fresh) { if (where === part) location.assign(address); continue; }
    if (fresh.outerHTML === old.outerHTML) continue;
    const back = stay(old);
    old.replaceWith(document.adoptNode(fresh));
    wake(fresh);
    back(fresh);
  }
  document.title = page.title;
}
