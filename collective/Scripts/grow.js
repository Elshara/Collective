// A field for text grows with what is in it, and says how much room is left when it gets tight.
import make from './make.js';
import t from './t.js';

export default function grow(area) {
  const knows = CSS.supports('field-sizing', 'content');
  const left = area.maxLength > 0 ? make('p', { class: 'help room-left', hidden: true, 'aria-live': 'polite' }) : null;
  if (left) area.after(left);
  const fit = () => {
    if (!knows) { area.style.height = 'auto'; area.style.height = `${area.scrollHeight + 2}px`; }
    if (!left) return;
    const room = area.maxLength - area.value.length;
    left.hidden = room > area.maxLength * 0.15;
    if (!left.hidden) left.textContent = t('{n} characters left', { n: room });
  };
  area.addEventListener('input', fit);
  area.form?.addEventListener('reset', () => setTimeout(fit));
  fit();
}
