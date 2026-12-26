// Shows a handle at the corner of a chosen picture, video or frame. It can be drawn with the mouse or moved with the arrow keys.
//
//     size(editor, picture)
import change from './change.js';
import make from '../make.js';
import t from '../t.js';

export default function size(editor, element) {
  const { room, page } = editor;
  let handle = room.querySelector(':scope > .editor-handle');
  const target = element?.closest?.('figure') && page.contains(element.closest('figure')) ? element.closest('figure') : element;
  if (!element?.isConnected || !element.matches('img, video, .object-iframe, .object-program')) { handle?.remove(); return; }
  const isFrame = element.matches('[data-keeps]');
  const place = () => {
    const [box, one] = [room.getBoundingClientRect(), element.getBoundingClientRect()];
    handle.style.left = `${one.right - box.left - 9 + room.scrollLeft}px`;
    handle.style.top = `${one.bottom - box.top - 9 + room.scrollTop}px`;
  };
  const whole = () => page.clientWidth - parseFloat(getComputedStyle(page).paddingInlineStart) * 2;
  const set = share => {
    const part = Math.max(5, Math.min(100, Math.round(share)));
    if (isFrame) {
      const template = document.createElement('template');
      template.innerHTML = element.dataset.keeps;
      const frame = template.content.firstElementChild;
      const height = Math.max(80, Math.round(element.getBoundingClientRect().width * 9 / 16 * part / 100));
      if (element.matches('.object-program')) frame.setAttribute('height', height); else frame.style.maxInlineSize = part === 100 ? '' : `${part}%`;
      if (!frame.getAttribute('style')) frame.removeAttribute('style');
      element.dataset.keeps = frame.outerHTML;
      element.style.maxInlineSize = part === 100 ? '' : `${part}%`;
    } else { target.style.width = part === 100 ? '' : `${part}%`; if (target !== element) element.style.width = ''; if (!target.getAttribute('style')) target.removeAttribute('style'); }
    handle.setAttribute('aria-valuenow', part);
    handle.setAttribute('aria-valuetext', `${part} %`);
    handle.title = `${part} %`;
    place();
    return part;
  };
  handle?.remove();
  const now = Math.min(100, Math.round(target.getBoundingClientRect().width / whole() * 100));
  handle = make('div', { class: 'editor-handle', role: 'slider', tabindex: '0', 'aria-label': t('Width'), 'aria-valuemin': 5, 'aria-valuemax': 100, 'aria-valuenow': now, contenteditable: 'false' });
  room.append(handle);
  place();
  if (element.localName === 'img' && !element.complete) element.addEventListener('load', place, { once: true });
  handle.addEventListener('pointerdown', event => {
    event.preventDefault();
    handle.setPointerCapture(event.pointerId);
    const from = event.clientX;
    const width = target.getBoundingClientRect().width;
    const isTurned = getComputedStyle(page).direction === 'rtl' || target.matches('.align-right');
    // The middle stays where it is, so both sides move
    const by = target.matches('.align-center') || (!target.matches('.align-left, .align-right') && getComputedStyle(target).marginInlineStart === 'auto') ? 2 : 1;
    const move = ({ clientX }) => set((width + (clientX - from) * (isTurned ? -1 : 1) * by) / whole() * 100);
    const end = () => { handle.removeEventListener('pointermove', move); change(editor, () => {}); size(editor, element); };
    handle.addEventListener('pointermove', move);
    handle.addEventListener('pointerup', end, { once: true });
    handle.addEventListener('pointercancel', end, { once: true });
  });
  handle.addEventListener('keydown', event => {
    const by = { ArrowRight: 5, ArrowUp: 5, ArrowLeft: -5, ArrowDown: -5, Home: -100, End: 100 }[event.key];
    if (event.key === 'Escape') { event.preventDefault(); editor.focus(); return; }
    if (!by) return;
    event.preventDefault();
    change(editor, () => set(Number(handle.getAttribute('aria-valuenow')) + by));
    handle.focus();
  });
}
