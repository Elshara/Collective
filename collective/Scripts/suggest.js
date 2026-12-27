// Offers answers below a field while somebody types.
//
//     suggest(input, { from: words => load(`/part/suggest/tags?words=${words}`), pick: one => add(one.title) })
import drop from './drop.js';
import icon from './icon.js';
import make from './make.js';

let number = 0;

export default function suggest(input, { from, pick, words = () => input.value.trim(), least = 1, wait = 140, isFirstChosen = true }) {
  const id = `suggestions-${++number}`;
  const list = make('ul', { class: 'suggestions', role: 'listbox', id });
  let found = [];
  let at = -1;
  let clock;
  let asked = 0;
  for (const [name, value] of Object.entries({ role: 'combobox', autocomplete: 'off', 'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': id })) input.setAttribute(name, value);
  const close = () => { if (list.isConnected && list.matches(':popover-open')) list.hidePopover(); input.setAttribute('aria-expanded', 'false'); input.removeAttribute('aria-activedescendant'); found = []; at = -1; };
  const go = to => {
    at = to;
    [...list.children].forEach((row, n) => { row.setAttribute('aria-selected', n === at ? 'true' : 'false'); if (n === at) row.scrollIntoView({ block: 'nearest' }); });
    if (at >= 0) input.setAttribute('aria-activedescendant', `${id}-${at}`); else input.removeAttribute('aria-activedescendant');
  };
  const choose = n => { const one = found[n]; close(); if (one) pick(one); };
  const show = async () => {
    const text = words();
    const mine = ++asked;
    if (text === null || text.length < least) { close(); return; }
    let answer = [];
    try { answer = await from(text); } catch { /* no suggestions, then */ }
    if (mine !== asked || !input.isConnected) return;
    found = answer ?? [];
    if (!found.length) { close(); return; }
    list.replaceChildren(...found.map((one, n) => make('li', { role: 'option', id: `${id}-${n}`, 'aria-selected': 'false', onpointerdown: event => { event.preventDefault(); choose(n); } },
      one.picture ? make('img', { src: one.picture, alt: '', class: one.isRound === false ? 'thumbnail' : 'thumbnail is-round' }) : (one.icon ? icon(one.icon) : null),
      make('span', { class: 'grow' }, make('b', {}, one.title), one.about ? make('small', {}, one.about) : null))));
    if (!list.isConnected || !list.matches(':popover-open')) drop(input, list, { kind: 'manual' });
    list.style.minWidth = `${Math.min(input.getBoundingClientRect().width, innerWidth - 16)}px`;
    input.setAttribute('aria-expanded', 'true');
    go(isFirstChosen ? 0 : -1);
  };
  input.addEventListener('input', () => { clearTimeout(clock); clock = setTimeout(show, wait); });
  input.addEventListener('blur', () => { asked++; clearTimeout(clock); setTimeout(close, 120); });
  input.addEventListener('keydown', event => {
    if (!found.length || event.isComposing) return;
    const to = { ArrowDown: (at + 1) % found.length, ArrowUp: (at <= 0 ? found.length : at) - 1 }[event.key];
    if (to !== undefined) { event.preventDefault(); go(to); return; }
    if ((event.key === 'Enter' || event.key === 'Tab') && at >= 0) { event.preventDefault(); event.stopImmediatePropagation(); choose(at); return; }
    if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); close(); }
  });
  return { show, close };
}
