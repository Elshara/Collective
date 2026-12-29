// Fetches the page once more and shows what is new, without moving the page or the keyboard, and without touching what
// somebody is writing.
//
//     await refresh()    await refresh('/photos?sort=best', '[data-list=list]')
import load from './load.js';
import renew from './Menu/renew.js';
import stay from './stay.js';
import wake from './wake.js';

export default async function refresh(address = location.href, part = '#main') {
  let page;
  try { page = new DOMParser().parseFromString(await load(address, { as: 'text' }), 'text/html'); } catch { return; }
  const main = document.querySelector('#main');
  const parts = part === '#main' && main?.querySelector('form.is-touched') ? [...main.querySelectorAll('[data-list], [data-doings], [data-buttons]')].map(one => { const [name] = ['list', 'doings', 'buttons'].filter(name => one.dataset[name]); return `[data-${name}="${one.dataset[name]}"]`; }) : [part];
  for (const where of parts) {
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
  renew(page);
  document.title = page.title;
  // Another look counts at once; another language needs everything anew, as soon as nobody is in the middle of something
  const [html, fresh] = [document.documentElement, page.documentElement];
  const [style, wanted] = [document.head.querySelector('style'), page.head.querySelector('style')];
  if (style && wanted && style.textContent !== wanted.textContent) style.textContent = wanted.textContent;
  if (html.dataset.tone !== fresh.dataset.tone) { if (fresh.dataset.tone) html.dataset.tone = fresh.dataset.tone; else delete html.dataset.tone; }
  if (html.lang !== fresh.lang || html.dir !== fresh.dir) { if (document.querySelector('dialog[open]')) html.dataset.isTurned = '1'; else location.reload(); }
}
