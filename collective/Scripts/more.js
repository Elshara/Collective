// The end of a list: loads what comes next when somebody gets there. After five times it asks, so that the foot of the page can be reached.
import load from './load.js';
import make from './make.js';
import t from './t.js';
import wake from './wake.js';

export default function more(nav) {
  const view = nav.closest('[data-list]');
  const items = view?.querySelector('[data-items]');
  let next = nav.querySelector('[rel=next]')?.href;
  if (!items || !next || nav.closest('form') || items.matches('tbody') || nav.querySelector('[rel=prev]')) return;
  let times = 0;
  const button = make('button', { type: 'button', class: 'button', onclick: () => go() }, t('Show more'));
  const go = async () => {
    if (button.getAttribute('aria-busy')) return;
    button.setAttribute('aria-busy', 'true');
    let page;
    try { page = new DOMParser().parseFromString(await load(next, { as: 'text' }), 'text/html'); } catch { button.removeAttribute('aria-busy'); return; }
    const fresh = page.querySelector(`[data-list="${view.dataset.list}"]`);
    const here = new Set([...items.querySelectorAll('[data-thing]')].map(one => one.dataset.thing));
    const rows = [...(fresh?.querySelector('[data-items]')?.children ?? [])].filter(one => !here.has(one.dataset.thing ?? one.querySelector('[data-thing]')?.dataset.thing));
    const hadFocus = document.activeElement === button;
    items.append(...rows.map(row => document.adoptNode(row)));
    rows.forEach(wake);
    if (hadFocus) rows[0]?.querySelector('a, button')?.focus();
    next = fresh?.querySelector('[rel=next]')?.href;
    button.removeAttribute('aria-busy');
    times++;
    if (!next) { nav.remove(); watcher.disconnect(); } else if (times < 5) { watcher.unobserve(nav); watcher.observe(nav); }
  };
  nav.replaceChildren(make('p', { class: 'more-button' }, button));
  const watcher = new IntersectionObserver(entries => { if (entries.some(entry => entry.isIntersecting) && times < 5) go(); }, { rootMargin: '900px' });
  watcher.observe(nav);
}
