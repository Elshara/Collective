// A list of suggestions at the caret, for what somebody has begun to type. The arrow keys, Enter and Tab choose; Escape closes.
//
//     const list = offer(editor, one => …)    list.show([{ title, about, icon }], anchor)
import drop from '../drop.js';
import icon from '../icon.js';
import make from '../make.js';

let number = 0;

export default function offer(editor, pick) {
  const id = `offers-${++number}`;
  const list = make('ul', { class: 'suggestions', role: 'listbox', id });
  let found = [];
  let at = -1;
  const field = () => (editor.mode === 'rich' ? editor.page : editor.area);
  const isOpen = () => list.isConnected && list.matches(':popover-open');
  const close = () => { if (isOpen()) list.hidePopover(); for (const one of [editor.page, editor.area]) { one.removeAttribute('aria-activedescendant'); one.removeAttribute('aria-controls'); } found = []; };
  const go = to => {
    at = to;
    [...list.children].forEach((row, n) => { row.setAttribute('aria-selected', n === at ? 'true' : 'false'); if (n === at) row.scrollIntoView({ block: 'nearest' }); });
    field().setAttribute('aria-activedescendant', `${id}-${at}`);
  };
  const choose = n => { const one = found[n]; close(); if (one) pick(one); };
  const show = (rows, anchor) => {
    found = rows;
    if (!rows.length) { close(); return; }
    list.replaceChildren(...rows.map((one, n) => make('li', { role: 'option', id: `${id}-${n}`, 'aria-selected': 'false', onpointerdown: event => { event.preventDefault(); choose(n); } },
      one.sign ? make('span', { class: 'suggestion-sign' }, one.sign) : (one.picture ? make('img', { src: one.picture, alt: '', class: one.isRound === false ? 'thumbnail' : 'thumbnail is-round' }) : (one.icon ? icon(one.icon) : null)),
      make('span', { class: 'grow' }, make('b', {}, one.title), one.about ? make('small', {}, one.about) : null))));
    if (isOpen()) list.hidePopover();
    drop(anchor, list, { kind: 'manual' });
    field().setAttribute('aria-controls', id);
    go(0);
  };
  const press = event => {
    if (!isOpen() || !found.length || event.isComposing) return;
    const to = { ArrowDown: (at + 1) % found.length, ArrowUp: (at + found.length - 1) % found.length }[event.key];
    if (to !== undefined) { event.preventDefault(); event.stopImmediatePropagation(); go(to); } else if (event.key === 'Enter' || event.key === 'Tab') { event.preventDefault(); event.stopImmediatePropagation(); choose(at); } else if (event.key === 'Escape') { event.preventDefault(); event.stopImmediatePropagation(); close(); }
  };
  editor.box.addEventListener('keydown', press, { capture: true });
  for (const one of [editor.page, editor.area]) one.addEventListener('blur', () => setTimeout(close, 150));
  return { show, close, isOpen };
}
