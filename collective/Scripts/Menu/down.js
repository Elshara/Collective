// Pulls down a menu, and lets it be worked like that of a program. The arrows go up and down, into the menus inside of it and out again; letters go to the entry
// that begins with them; the return key or the space bar takes an entry; Escape goes one step back; Tab leaves. With the mouse, a menu inside opens as soon as one
// rests on its entry. Each entry is a link or a button that the server has made (see Menu/pull.php), and does here what it does anywhere else.
//
//     const { enter, close } = down(list, { from: title, side: step => …, ended: how => … })    how: 'chosen', 'back', 'on' (with Tab) or 'away'
import t from '../t.js';
import tell from '../tell.js';
import wake from '../wake.js';
import entries from './entries.js';
import get from './get.js';
import place from './place.js';
import says from './says.js';

export default function down(root, { from, isLast = false, hasFocus = true, side = null, ended = null } = {}) {
  const open = []; // the menus that can be seen, the outer one first
  const isTurned = document.documentElement.dir === 'rtl';
  const opener = from instanceof Element ? from : null;
  let [isEnded, typed, pause, rest, spot] = [false, '', 0, 0, ''];

  const show = (list, item, how) => {
    list.popover = 'manual';
    list.showPopover();
    says(list);
    place(list, item, open.length ? 'beside' : 'below');
    open.push({ list, item });
    item.setAttribute?.('aria-expanded', 'true');
    if (how.hasFocus) { const all = entries(list); (how.isLast ? all.at(-1) : all[0])?.focus(); }
  };
  const hide = to => {
    while (open.length > to) {
      const { list, item } = open.pop();
      if (list.matches(':popover-open')) list.hidePopover();
      item.setAttribute?.('aria-expanded', 'false');
    }
  };
  const level = one => open.findIndex(({ list }) => list === one.closest('[role=menu]'));
  // Opens what is inside of an entry. What is needed rarely is fetched only now
  const into = async (item, how = {}) => {
    hide(level(item) + 1);
    let list = item.parentElement.querySelector(':scope > [role=menu]:not([data-aside])');
    if (!list) {
      if (item.getAttribute('aria-busy')) return;
      item.setAttribute('aria-busy', 'true');
      try { list = await get(item.href); } catch { list = null; }
      item.removeAttribute('aria-busy');
      if (!list) { tell(t('That did not work. Please try again.'), { bad: true }); return; }
      item.after(list);
      await wake(list);
      if (isEnded || level(item) < 0 || document.activeElement !== item) return; // somebody has gone on in the meantime
    }
    show(list, item, { hasFocus: true, ...how });
  };
  // With the right button, or the key for menus, an entry shows into which toolbars it can be put
  const aside = async item => {
    hide(level(item) + 1);
    item.parentElement.querySelector(':scope > [data-aside]')?.remove();
    const address = new URL('/menu/own/put', location.href);
    for (const [name, value] of Object.entries({ what: item.dataset.key, of: document.querySelector('.menu-bar')?.dataset.of })) if (value) address.searchParams.set(name, value);
    let list;
    try { list = await get(address); } catch { return; }
    list.dataset.aside = '';
    item.parentElement.append(list);
    await wake(list);
    if (isEnded || level(item) < 0 || document.activeElement !== item) return;
    show(list, item, { hasFocus: true });
  };
  const close = how => {
    if (isEnded) return;
    isEnded = true;
    clearTimeout(rest);
    for (const [name, listener] of Object.entries(own)) root.removeEventListener(name, listener);
    root.removeEventListener('click', choose, true);
    document.removeEventListener('pointerdown', away, true);
    removeEventListener('blur', leave);
    removeEventListener('resize', follow);
    removeEventListener('scroll', follow, true);
    // The keyboard goes back first: what is closed must not have it
    ended?.(how);
    hide(0);
  };
  const back = at => { const { item } = open[at]; item.focus(); hide(at); };

  const own = {
    keydown(event) {
      const [list, item, { key }] = [event.target.closest('[role=menu]'), event.target.closest('[role^=menuitem]'), event];
      if (!item || event.ctrlKey || event.metaKey || event.altKey) return;
      const all = entries(list);
      const at = all.indexOf(item);
      const go = to => all[(to + all.length) % all.length].focus();
      const [on, out] = isTurned ? ['ArrowLeft', 'ArrowRight'] : ['ArrowRight', 'ArrowLeft'];
      const holds = item.hasAttribute('aria-haspopup');
      spot = '';
      if (key === 'Tab') { close('on'); return; }
      if (key === 'ArrowDown') go(at + 1);
      else if (key === 'ArrowUp') go(at - 1);
      else if (key === 'Home') go(0);
      else if (key === 'End') go(-1);
      else if (key === 'PageDown') go(Math.min(all.length - 1, at + 8));
      else if (key === 'PageUp') go(Math.max(0, at - 8));
      else if (key === on) { if (holds) into(item); else side?.(1); }
      else if (key === out) { if (level(item) > 0) back(level(item)); else side?.(-1); }
      else if (key === 'Escape') { if (level(item) > 0) back(level(item)); else close('back'); }
      else if (key === 'Enter' || key === ' ' && !typed) { if (holds) into(item); else item.click(); }
      else if (key.length === 1) {
        // The same letter again goes to the next entry that begins with it; several letters are the beginning of its name
        clearTimeout(pause);
        pause = setTimeout(() => { typed = ''; }, 700);
        typed = typed === key.toLowerCase() ? typed : typed + key.toLowerCase();
        const begins = one => (one.querySelector('.pull-title') ?? one).textContent.trim().toLowerCase().startsWith(typed);
        const start = typed.length > 1 ? at : at + 1;
        [...all.slice(start), ...all.slice(0, start)].find(begins)?.focus();
      } else return;
      event.preventDefault();
      event.stopPropagation();
    },
    contextmenu(event) {
      const item = event.target.closest('[role^=menuitem][data-key]');
      event.preventDefault();
      event.stopPropagation();
      if (!item || !document.body.dataset.person || item.closest('[data-aside]')) return;
      clearTimeout(rest);
      item.focus({ preventScroll: true });
      aside(item);
    },
    // Only a mouse that has moved counts: a menu that opens below a resting one, or that is scrolled by the keyboard, must not jump
    pointermove(event) {
      const now = `${event.screenX} ${event.screenY}`;
      const isStill = spot === now;
      spot = now;
      const item = event.target.closest('[role^=menuitem]');
      if (event.pointerType !== 'mouse' || isStill || !item || item === document.activeElement) return;
      item.focus({ preventScroll: true });
      clearTimeout(rest);
      const at = level(item);
      const holds = item.hasAttribute('aria-haspopup');
      if (open[at + 1]?.item === item) return;
      rest = setTimeout(() => { if (document.activeElement !== item) return; if (holds) into(item, { hasFocus: false }); else hide(at + 1); }, holds ? 130 : 280);
    },
    focusout(event) { if (event.relatedTarget && !root.contains(event.relatedTarget) && !opener?.contains(event.relatedTarget)) close('away'); },
  };
  // What somebody takes does its work after the menu has gone, and with the keyboard back where it was
  const choose = event => {
    const item = event.target.closest('[role^=menuitem]');
    if (!item || event.ctrlKey || event.metaKey) return;
    if (item.hasAttribute('aria-disabled') || item.hasAttribute('aria-haspopup')) { event.preventDefault(); event.stopPropagation(); }
    if (item.hasAttribute('aria-disabled')) return;
    if (item.hasAttribute('aria-haspopup')) into(item); else close('chosen');
  };
  const away = event => { if (!root.contains(event.target) && !opener?.contains(event.target)) close('away'); };
  const leave = () => close('back');
  const follow = event => { if (!(event.target instanceof Node && root.contains(event.target))) open.forEach(({ list, item }, n) => place(list, item, n ? 'beside' : 'below')); };

  for (const [name, listener] of Object.entries(own)) root.addEventListener(name, listener);
  root.addEventListener('click', choose, true);
  document.addEventListener('pointerdown', away, true);
  addEventListener('blur', leave);
  addEventListener('resize', follow);
  addEventListener('scroll', follow, { capture: true, passive: true });
  show(root, from, { hasFocus, isLast });
  return { close, enter: (how = {}) => { const all = entries(root); (how.isLast ? all.at(-1) : all[0])?.focus(); } };
}
