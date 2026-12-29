// Finds a function while somebody writes what it is about. The server knows all menus, and which words fit (see Menu/find.php). The arrow down goes to what has been
// found, the return key takes the first.
import load from './load.js';
import t from './t.js';
import wake from './wake.js';

export default function find(form) {
  const input = form.querySelector('input[type=search]');
  const [found, all, says] = ['[data-found]', '.all-menus', '[data-said]'].map(where => form.parentElement.querySelector(where));
  let [asking, clock] = [null, 0];
  const first = () => found.querySelector('a[href], button');
  const look = async () => {
    clearTimeout(clock);
    asking?.abort();
    const words = input.value.trim();
    if (all) all.hidden = words !== '';
    if (!words) { found.replaceChildren(); says.textContent = ''; return; }
    asking = new AbortController();
    const address = new URL(form.getAttribute('action'), location.href);
    for (const [name, value] of new FormData(form)) address.searchParams.set(name, value);
    address.searchParams.set('part', '1');
    form.setAttribute('aria-busy', 'true');
    let html;
    try { html = await load(address, { as: 'text', signal: asking.signal, isQuiet: true }); } catch (error) { if (error.name !== 'AbortError') says.textContent = t('That did not work. Please try again.'); return; }
    form.removeAttribute('aria-busy');
    const fresh = document.createElement('template');
    fresh.innerHTML = html;
    found.replaceChildren(...document.importNode(fresh.content.querySelector('[data-found]'), true).childNodes);
    says.textContent = fresh.content.querySelector('[data-said]').textContent;
    wake(found);
  };
  input.addEventListener('input', () => { clearTimeout(clock); clock = setTimeout(look, 160); });
  form.addEventListener('submit', async event => { event.preventDefault(); if (input.value.trim() && !first()) await look(); first()?.click(); });
  input.addEventListener('keydown', event => { if (event.key === 'ArrowDown' && first()) { event.preventDefault(); event.stopPropagation(); first().focus(); } });
}
