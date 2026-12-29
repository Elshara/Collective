// The button behind which everything stands that can be done with an idea: its menu is fetched only when somebody wants it, and pulled down right there.
import ask from './ask.js';
import down from './Menu/down.js';
import get from './Menu/get.js';
import { keep } from './Menu/last.js';
import room from './room.js';
import wake from './wake.js';

let last = null; // the list from before: what has been taken from it may still be at work

export default function pull(link) {
  if (!HTMLElement.prototype.showPopover) { ask(link); return; }
  for (const [name, value] of Object.entries({ role: 'button', 'aria-haspopup': 'menu', 'aria-expanded': 'false' })) link.setAttribute(name, value);
  let now = null;
  const open = async (to = null) => {
    if (link.getAttribute('aria-busy')) return;
    link.setAttribute('aria-busy', 'true');
    let list = null;
    try { list = await get(link.href); } catch { location.href = link.href; return; } finally { link.removeAttribute('aria-busy'); }
    last?.remove();
    last = list;
    room().append(list);
    await wake(list);
    now = down(list, { from: link, to, ended: (how, way) => {
      now = null;
      if (how === 'chosen') keep(() => open(way));
      if (how !== 'away') link.focus({ preventScroll: true });
    } });
  };
  link.addEventListener('keydown', event => { if (event.key === ' ' || event.key === 'ArrowDown') { event.preventDefault(); link.click(); } });
  link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    if (now) now.close('back'); else open();
  });
}
