// Slides that can be moved with buttons and arrow keys.
import icon from './icon.js';
import make from './make.js';
import t from './t.js';

export default function slides(box) {
  const go = step => box.scrollBy({ left: step * box.clientWidth, behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  box.addEventListener('keydown', event => { const step = { ArrowLeft: -1, ArrowRight: 1 }[event.key]; if (step && event.target === box) { event.preventDefault(); go(step); } });
  box.after(make('div', { class: 'slides-tools' }, make('button', { type: 'button', class: 'round', 'aria-label': t('Back'), onclick: () => go(-1) }, icon('chevron-left')), make('button', { type: 'button', class: 'round', 'aria-label': t('Next'), onclick: () => go(1) }, icon('chevron-right'))));
}
