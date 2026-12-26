// A handle beside every part of the text: draw it to another place, also into columns and boxes, or click for more.
//
//     grip(editor)
import blocks from './blocks.js';
import change from './change.js';
import choose from './choose.js';
import drop from '../drop.js';
import icon from '../icon.js';
import isEmpty from './isEmpty.js';
import make from '../make.js';
import steps from '../steps.js';
import t from '../t.js';
import use from './use.js';

const rooms = 'blockquote, aside, section, article, details, .columns > div, .cards > *, td, th';

export default function grip(editor) {
  const { page, room, tools } = editor;
  const handle = make('button', { type: 'button', class: 'editor-grip', tabindex: '-1', 'aria-label': t('Move or change this part'), title: t('Draw to move, click for more'), contenteditable: 'false', hidden: true }, icon('grip'));
  const line = make('div', { class: 'editor-drop', hidden: true });
  room.append(handle, line);
  let part = null;
  let isBusy = false;
  const partAt = (x, y) => {
    const box = page.getBoundingClientRect();
    const under = document.elementFromPoint(Math.max(box.left + 40, Math.min(x, box.right - 8)), y);
    let one = under && page.contains(under) && under !== page ? under : null;
    if (!one) { one = [...page.children].find(child => { const at = child.getBoundingClientRect(); return y >= at.top - 4 && y <= at.bottom + 4; }) ?? null; return one; }
    while (one.parentNode !== page && !one.parentNode.matches(rooms) && !(one.localName === 'li')) one = one.parentNode;
    return one;
  };
  const place = () => {
    if (!part?.isConnected) { handle.hidden = true; return; }
    const [box, at] = [room.getBoundingClientRect(), part.getBoundingClientRect()];
    handle.style.top = `${at.top - box.top + room.scrollTop + Math.min(4, at.height / 2)}px`;
    handle.style.left = `${Math.max(0, at.left - box.left - (part.localName === 'li' ? 44 : 26))}px`;
    handle.hidden = false;
  };
  room.addEventListener('pointermove', event => { if (isBusy || event.pointerType === 'touch' || handle.contains(event.target)) return; part = partAt(event.clientX, event.clientY); place(); });
  room.addEventListener('pointerleave', () => { if (!isBusy) handle.hidden = true; });
  page.addEventListener('keydown', () => { if (!isBusy) handle.hidden = true; });
  const menu = () => {
    const mark = () => { const now = document.createRange(); if (part.matches('hr, figure, .object')) now.selectNode(part); else { now.selectNodeContents(part); if (isEmpty(part)) now.collapse(true); } choose(editor, now); };
    const kinds = ['paragraph', 'heading_2', 'heading_3', 'bullets', 'numbers', 'checks', 'quote', 'tip', 'details'].filter(name => tools[name]);
    const item = name => make('button', { type: 'button', onclick: () => { panel.hidePopover(); mark(); use(editor, name); } }, icon(tools[name].icon), tools[name].title);
    const panel = make('div', { class: 'menu-list editor-pick' }, ...(part.matches('p, h1, h2, h3, h4, h5, h6, ul, ol, li, blockquote, aside, details') ? [make('small', { class: 'quiet' }, t('Turn it into')), ...kinds.map(item), make('hr')] : []), ...['item_up', 'item_down', 'item_copy', 'attributes', 'item_delete'].filter(name => tools[name]).map(item));
    steps(panel);
    isBusy = true;
    drop(handle, panel, { ended: () => { isBusy = false; setTimeout(() => panel.remove()); } });
    panel.querySelector('button')?.focus();
  };
  handle.addEventListener('pointerdown', event => {
    event.preventDefault();
    handle.setPointerCapture(event.pointerId);
    const [x, y] = [event.clientX, event.clientY];
    let target = null;
    let isDrawn = false;
    const move = now => {
      if (!isDrawn && Math.hypot(now.clientX - x, now.clientY - y) < 5) return;
      isDrawn = isBusy = true;
      room.classList.add('is-moving');
      part.classList.add('is-moving-part');
      if (now.clientY < 80) scrollBy(0, -14); else if (now.clientY > innerHeight - 60) scrollBy(0, 14);
      const isItem = part.localName === 'li';
      const under = document.elementFromPoint(now.clientX, now.clientY);
      let home = under?.closest?.(rooms);
      if (!home || !page.contains(home) || part.contains(home)) home = page;
      let children = [...home.children].filter(one => one !== part && one.localName !== 'summary' && !one.matches('.editor-only'));
      if (isItem) { const list = under?.closest?.('ul, ol'); if (list && page.contains(list) && !part.contains(list)) children = [...list.children].filter(one => one !== part); }
      let best = null;
      let least = Infinity;
      for (const one of children) { const at = one.getBoundingClientRect(); for (const [edge, isAfter] of [[at.top, false], [at.bottom, true]]) { const distance = Math.abs(now.clientY - edge); if (distance < least) { least = distance; best = { one, isAfter, at }; } } }
      target = best;
      line.hidden = !best;
      if (!best) return;
      const box = room.getBoundingClientRect();
      line.style.top = `${(best.isAfter ? best.at.bottom + 3 : best.at.top - 3) - box.top + room.scrollTop}px`;
      line.style.left = `${best.at.left - box.left}px`;
      line.style.width = `${best.at.width}px`;
    };
    const end = () => {
      handle.removeEventListener('pointermove', move);
      room.classList.remove('is-moving');
      part.classList.remove('is-moving-part');
      if (!part.className) part.removeAttribute('class');
      line.hidden = true;
      isBusy = false;
      if (!isDrawn) { menu(); return; }
      if (target) change(editor, () => {
        const from = part.parentNode;
        // An item among paragraphs becomes a list of its own
        let moved = part;
        if (part.localName === 'li' && target.one.localName !== 'li') { moved = from.cloneNode(false); moved.removeAttribute('id'); moved.append(part); }
        if (part.localName !== 'li' && target.one.localName === 'li') { moved = make('li'); moved.append(part); }
        if (target.isAfter) target.one.after(moved); else target.one.before(moved);
        if (from !== page && !from.childElementCount && !from.textContent.trim()) { if (from.matches(rooms)) from.append(make('p', {}, make('br'))); else from.remove(); }
        const [first] = blocks(editor, (() => { const now = document.createRange(); now.selectNodeContents(part); now.collapse(true); return now; })());
        if (first && page.contains(first)) choose(editor, first, 0);
      });
      place();
    };
    handle.addEventListener('pointermove', move);
    handle.addEventListener('pointerup', end, { once: true });
    handle.addEventListener('pointercancel', end, { once: true });
  });
}
