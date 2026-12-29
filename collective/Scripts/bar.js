// The menu at the top of every page, worked like that of a program: a title pulls down what it holds, right below it, and the arrow keys go from one to the next.
// Whatever is taken from it, the keyboard is back where it was. On small screens one button opens everything; without scripts, each title leads to a page.
import along, { opens } from './Menu/along.js';
import behind from './Menu/behind.js';
import down from './Menu/down.js';
import { keep } from './Menu/last.js';
import lists from './Menu/lists.js';
import reach from './Menu/reach.js';
import thingOf from './Menu/on.js';
import where, { place } from './Menu/where.js';

export default function bar(box) {
  // It can be replaced by a new one, when somebody has changed what stands in it: then what it has set up beyond itself is over
  const over = new AbortController();
  box.addEventListener('leaves', () => over.abort());
  // Whatever is jumped to stands below the menu
  const measure = () => document.documentElement.style.setProperty('--bar', `${Math.round(box.getBoundingClientRect().height)}px`);
  if (window.ResizeObserver) new ResizeObserver(measure).observe(box); else measure();
  const row = box.querySelector('.menu-ways');
  if (!row || !HTMLElement.prototype.showPopover) return;
  const titles = [...row.querySelectorAll('.menu-way')];
  row.setAttribute('role', 'menubar');
  // What somebody has put there themselves can also do something at once, instead of holding something
  const holds = title => 'menu' in title.dataset;
  for (const [n, title] of titles.entries()) {
    for (let one = title.parentElement; one !== row; one = one.parentElement) one.setAttribute('role', 'none');
    for (const [name, value] of Object.entries({ role: 'menuitem', ...(holds(title) && { 'aria-haspopup': 'menu', 'aria-expanded': 'false' }), tabindex: n ? '-1' : '0' })) title.setAttribute(name, value);
  }
  let now = null; // the menu that is open
  let back = null; // leads to where somebody has come from
  const isTurned = document.documentElement.dir === 'rtl';
  const go = title => { for (const one of titles) one.tabIndex = one === title ? 0 : -1; title.focus(); };
  const next = (title, step) => titles[(titles.indexOf(title) + step + titles.length) % titles.length];
  const leave = () => { const to = back ?? where(); [now, back] = [null, null]; to(); };
  const enter = () => {
    back ??= where();
    if (row.offsetParent) go(titles.find(one => one.tabIndex === 0) ?? titles[0]); else box.querySelector('.menu-all')?.focus();
  };
  const open = async (title, how = {}) => {
    back ??= where();
    if (now?.title === title) { now.enter(how); return; }
    now?.close('aside');
    go(title);
    if (!holds(title)) { if (how.isTaken) title.click(); return; }
    const address = new URL(title.href);
    if (title.dataset.menu === 'local') for (const [name, value] of Object.entries(thingOf(place()))) address.searchParams.set(name, value);
    title.setAttribute('aria-busy', 'true');
    const list = await behind(title, address);
    title.removeAttribute('aria-busy');
    if (!list) { location.href = address; return; }
    if (document.activeElement !== title || now) return; // somebody has gone on in the meantime
    now = { title, ...down(list, { ...how, from: title, side: step => open(next(title, step)), ended: (way, to) => {
      now = null;
      if (way === 'back' || way === 'on') title.focus();
      if (way === 'chosen') { keep(() => along([title.dataset.key, ...to], address.href)); leave(); }
      if (way === 'away') back = null;
    } }) };
  };
  // Somebody comes back to a function that they have taken: only what is there and can be seen is opened
  opens((key, to) => {
    const title = box.isConnected && row.offsetParent ? titles.find(one => one.dataset.key === key) : null;
    if (title) open(title, { to });
    return !!title;
  });
  row.addEventListener('keydown', event => {
    const { key, target: title } = event;
    if (!titles.includes(title) || event.ctrlKey || event.metaKey || event.altKey) return;
    const [on, before] = isTurned ? ['ArrowLeft', 'ArrowRight'] : ['ArrowRight', 'ArrowLeft'];
    const to = { [on]: next(title, 1), [before]: next(title, -1), Home: titles[0], End: titles.at(-1) }[key];
    const lettered = titles.find(one => one.dataset.letter === key.toLowerCase());
    if (key === 'Tab') { now?.close('on'); back = null; return; }
    if (to) { if (now) open(to, { hasFocus: false }); else go(to); }
    else if (key === 'ArrowDown' || key === 'Enter' || key === ' ') open(title, { isTaken: key !== 'ArrowDown' });
    else if (key === 'ArrowUp') open(title, { isLast: true });
    else if (key === 'Escape') { if (now) now.close('back'); else leave(); }
    else if (lettered) open(lettered, { isTaken: true });
    else return;
    event.preventDefault();
  });
  row.addEventListener('click', event => {
    const title = event.target.closest('.menu-way');
    if (!title || !holds(title) || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    if (now?.title === title) { now.close('aside'); leave(); } else open(title);
  });
  // Once a menu is open, the mouse only has to go over the next title
  row.addEventListener('pointerover', event => {
    const title = event.target.closest('.menu-way');
    if (event.pointerType === 'mouse' && now && title && title !== now.title) open(title, { hasFocus: false });
  });
  for (const name of ['pointerover', 'pointerdown', 'focusin']) box.addEventListener(name, () => { if (row.offsetParent) lists(); });
  addEventListener('keydown', event => { if (event.key === 'Alt' && row.offsetParent && !document.querySelector('dialog:modal')) lists(); }, { signal: over.signal });
  const nav = row.closest('nav');
  reach({ signal: over.signal, enter, leave: () => (now ? (now.close('aside'), leave()) : leave()), open: letter => { const title = titles.find(one => one.dataset.letter === letter); if (title && row.offsetParent) open(title, { isTaken: true }); return !!title && !!row.offsetParent; }, isInside: () => nav.contains(document.activeElement) });
}
