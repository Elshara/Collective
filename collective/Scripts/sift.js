// The bar above a list: what somebody types or chooses is shown at once. The address follows, so that it can be kept and sent.
import load from './load.js';
import wake from './wake.js';

export default function sift(form) {
  const view = form.closest('[data-list]');
  const path = form.getAttribute('action');
  let asked = 0;
  let clock;
  const go = async (address, isWhole = false) => {
    if (!view) { location.href = address; return; }
    const mine = ++asked;
    view.setAttribute('aria-busy', 'true');
    let page;
    try { page = new DOMParser().parseFromString(await load(address, { as: 'text' }), 'text/html'); } catch { location.href = address; return; }
    if (mine !== asked) return;
    history.replaceState(null, '', address);
    view.removeAttribute('aria-busy');
    const fresh = page.querySelector(`[data-list="${view.dataset.list}"]`);
    if (!fresh) { location.href = address; return; }
    if (isWhole) { view.replaceWith(document.adoptNode(fresh)); wake(fresh); return; }
    // The bar stays, so that nobody loses the place while typing
    for (const child of [...view.children]) if (child !== form) child.remove();
    const badge = fresh.querySelector('.view-bar > details > summary');
    const own = form.querySelector(':scope > details > summary');
    if (badge && own) own.replaceChildren(...document.adoptNode(badge).childNodes);
    const rest = [...fresh.children].filter(child => !child.matches('.view-bar'));
    view.append(...rest.map(child => document.adoptNode(child)));
    rest.forEach(wake);
  };
  const address = () => {
    const query = new URLSearchParams();
    const values = [...new FormData(form)].filter(([, value]) => value !== '');
    const rows = new Set(values.filter(([name]) => /^where\[\d+\]\[0\]$/.test(name)).map(([name]) => name.slice(0, -3)));
    for (const [name, value] of values) if (!name.startsWith('where[') || rows.has(name.slice(0, -3))) query.append(name, value);
    return path + (query.size ? `?${query}` : '');
  };
  form.addEventListener('submit', event => { event.preventDefault(); const menu = form.querySelector(':scope > details[open]'); if (menu) menu.open = false; go(address()); });
  form.addEventListener('change', event => { if (!event.target.closest('.menu-list') && event.target.type !== 'search') go(address()); });
  form.addEventListener('input', event => { if (event.target.name !== 'words') return; clearTimeout(clock); clock = setTimeout(() => go(address()), 350); });
  view?.addEventListener('click', event => {
    const link = event.target.closest('.chips a, .sheet th a');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button || link.origin !== location.origin) return;
    event.preventDefault();
    go(link.pathname + link.search, true);
  });
}
