// The menu at the top of every page, worked like that of a program: a title pulls down what it holds, right below it, and the arrow keys go from one to the next.
// Whatever is taken from it, the keyboard is back where it was. On small screens one button opens everything; without scripts, each title leads to a page.
import down from './Menu/down.js';
import lists from './Menu/lists.js';
import reach from './Menu/reach.js';
import where from './Menu/where.js';

export default function bar(box) {
  // Whatever is jumped to stands below the menu
  const measure = () => document.documentElement.style.setProperty('--bar', `${Math.round(box.getBoundingClientRect().height)}px`);
  if (window.ResizeObserver) new ResizeObserver(measure).observe(box); else measure();
  const row = box.querySelector('.menu-ways');
  if (!row || !HTMLElement.prototype.showPopover) return;
  const titles = [...row.querySelectorAll('.menu-way')];
  row.setAttribute('role', 'menubar');
  for (const [n, title] of titles.entries()) {
    title.parentElement.setAttribute('role', 'none');
    for (const [name, value] of Object.entries({ role: 'menuitem', 'aria-haspopup': 'menu', 'aria-expanded': 'false', tabindex: n ? '-1' : '0' })) title.setAttribute(name, value);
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
    title.setAttribute('aria-busy', 'true');
    const list = (await lists())?.get(title.dataset.menu);
    title.removeAttribute('aria-busy');
    if (!list) { location.href = title.href; return; }
    if (document.activeElement !== title || now) return; // somebody has gone on in the meantime
    now = { title, ...down(list, { ...how, from: title, side: step => open(next(title, step)), ended: way => {
      now = null;
      if (way === 'back' || way === 'on') title.focus();
      if (way === 'chosen') leave();
      if (way === 'away') back = null;
    } }) };
  };
  row.addEventListener('keydown', event => {
    const { key, target: title } = event;
    if (!titles.includes(title) || event.ctrlKey || event.metaKey || event.altKey) return;
    const [on, before] = isTurned ? ['ArrowLeft', 'ArrowRight'] : ['ArrowRight', 'ArrowLeft'];
    const to = { [on]: next(title, 1), [before]: next(title, -1), Home: titles[0], End: titles.at(-1) }[key];
    const lettered = titles.find(one => one.dataset.letter === key.toLowerCase());
    if (key === 'Tab') { now?.close('on'); back = null; return; }
    if (to) { if (now) open(to, { hasFocus: false }); else go(to); }
    else if (key === 'ArrowDown' || key === 'Enter' || key === ' ') open(title);
    else if (key === 'ArrowUp') open(title, { isLast: true });
    else if (key === 'Escape') { if (now) now.close('back'); else leave(); }
    else if (lettered) open(lettered);
    else return;
    event.preventDefault();
  });
  row.addEventListener('click', event => {
    const title = event.target.closest('.menu-way');
    if (!title || event.ctrlKey || event.metaKey || event.shiftKey) return;
    event.preventDefault();
    if (now?.title === title) { now.close('aside'); leave(); } else open(title);
  });
  // Once a menu is open, the mouse only has to go over the next title
  row.addEventListener('pointerover', event => {
    const title = event.target.closest('.menu-way');
    if (event.pointerType === 'mouse' && now && title && title !== now.title) open(title, { hasFocus: false });
  });
  for (const name of ['pointerover', 'pointerdown', 'focusin']) box.addEventListener(name, () => { if (row.offsetParent) lists(); });
  addEventListener('keydown', event => { if (event.key === 'Alt' && row.offsetParent && !document.querySelector('dialog:modal')) lists(); });
  reach({ enter, leave: () => (now ? (now.close('aside'), leave()) : leave()), open: letter => { const title = titles.find(one => one.dataset.letter === letter); if (title && row.offsetParent) open(title); return !!title && !!row.offsetParent; }, isInside: () => box.contains(document.activeElement) });
}
