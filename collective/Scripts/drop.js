// Shows a panel next to an element: below it, or above it when there is more room; on phones at the bottom of the screen.
// Escape or a click elsewhere closes it.
//
//     drop(button, make('div', { class: 'menu-list' }, …))
import room from './room.js';

export default function drop(anchor, panel, { kind = 'auto', ended = null } = {}) {
  panel.popover = kind;
  panel.classList.add('drop');
  if (!panel.isConnected) room().append(panel);
  panel.showPopover();
  const place = () => {
    const from = anchor.getBoundingClientRect();
    const size = panel.getBoundingClientRect();
    const isTurned = document.documentElement.dir === 'rtl';
    const below = innerHeight - from.bottom;
    const isAbove = below < size.height + 12 && from.top > below;
    const left = isTurned || kind === 'manual' ? from.left : from.right - size.width;
    panel.style.top = isAbove ? 'auto' : `${from.bottom + 4}px`;
    panel.style.bottom = isAbove ? `${innerHeight - from.top + 4}px` : 'auto';
    panel.style.left = `${Math.max(8, Math.min(left, innerWidth - size.width - 8))}px`;
    panel.style.maxHeight = `${Math.max(160, (isAbove ? from.top : below) - 16)}px`;
  };
  place();
  const follow = event => { if (!panel.contains(event.target)) place(); };
  addEventListener('scroll', follow, { capture: true, passive: true });
  addEventListener('resize', place);
  panel.addEventListener('toggle', event => {
    if (event.newState !== 'closed') return;
    removeEventListener('scroll', follow, { capture: true });
    removeEventListener('resize', place);
    ended?.();
  });
  return panel;
}
