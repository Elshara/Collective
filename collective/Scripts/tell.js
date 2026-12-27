// Shows a short message at the bottom of the page, with the ways that lead on from it, or back to how it was.
//
//     tell('Published', { ways: [{ title: 'Have a look', address: '/posts/25', asks: false }] })
//     tell('Deleted', { ways: [{ title: 'Undo', address: '/do/undo', sends: { step: 25 } }] })
//     tell('Changed', { offer: ['Keep it', work] })
import icon from './icon.js';
import make from './make.js';
import room from './room.js';
import t from './t.js';
import wake from './wake.js';

// Whoever works with the keyboard or a screen reader needs time to get to a message with buttons: it stays until it is closed
let isPointing = false;
addEventListener('pointerdown', () => { isPointing = true; }, true);
addEventListener('keydown', event => {
  isPointing = false;
  if (event.key === 'Escape' && !event.defaultPrevented && !document.querySelector('dialog[open], :popover-open, details.menu[open]')) document.querySelector('.toasts')?.lastElementChild?.dispatchEvent(new Event('end'));
}, true);
let number = 0;

export default function tell(message, { ways = [], bad = false, offer = null } = {}) {
  if (!message) return;
  let toasts = room().querySelector(':scope > .toasts');
  if (!toasts) room().append(toasts = make('div', { class: 'toasts', role: 'status', 'aria-live': 'polite', 'aria-atomic': 'false' }));
  const hasWays = ways.length > 0 || !!offer;
  const id = `said-${++number}`;
  let clock;
  let before = null; // what had the keyboard before it came here
  const end = () => {
    clearTimeout(clock);
    const hadFocus = toast.contains(document.activeElement);
    toast.remove();
    if (hadFocus) (before?.isConnected ? before : document.querySelector('#main'))?.focus({ preventScroll: true });
  };
  // With its name, screen readers find it in their list of the parts of a page
  const toast = make(hasWays ? 'section' : 'div', { class: bad ? 'toast is-bad' : 'toast', role: bad ? 'alert' : null, 'aria-labelledby': hasWays ? id : null }, icon(bad ? 'circle-alert' : 'circle-check'), make('span', { class: 'grow', id }, message),
    offer && make('button', { type: 'button', onclick: () => { end(); offer[1](); } }, offer[0]),
    ...ways.map(way => way.sends
      ? make('form', { method: 'post', action: way.address, 'data-does': 'act' }, ...Object.entries(way.sends).map(([name, value]) => make('input', { type: 'hidden', name, value })), make('button', {}, way.title))
      : make('a', { href: way.address, 'data-does': way.asks ? 'ask' : null }, way.title)),
    make('button', { type: 'button', class: 'plain', 'aria-label': t('Close'), onclick: end }, icon('close')));
  toasts.append(toast);
  wake(toast);
  while (toasts.children.length > 3) toasts.firstElementChild.remove();
  const wait = () => { clearTimeout(clock); if (isPointing || !hasWays) clock = setTimeout(end, bad || hasWays ? 12000 : 6000); };
  toast.addEventListener('end', end);
  toast.addEventListener('pointerenter', () => clearTimeout(clock));
  toast.addEventListener('pointerleave', wait);
  toast.addEventListener('focusin', event => { clearTimeout(clock); if (!toast.contains(event.relatedTarget)) before = event.relatedTarget ?? before; });
  toast.addEventListener('keydown', event => { if (event.key === 'Escape') { event.preventDefault(); end(); } });
  wait();
}
