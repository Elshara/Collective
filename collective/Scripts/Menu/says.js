// Says what the entry is for that somebody has come to: in a line at the end of its menu for whoever looks, and as its description for whoever listens.
//
//     says(list)
import entries from './entries.js';
import make from '../make.js';

let n = 0;

export default function says(list) {
  const all = entries(list).filter(one => one.dataset.says);
  if (!all.length || list.querySelector(':scope > .pull-says')) return;
  for (const one of all) {
    const text = make('span', { id: `says-${++n}`, hidden: true }, one.dataset.says);
    one.parentElement.append(text);
    one.setAttribute('aria-describedby', text.id);
  }
  // It has its place from the beginning, so that nothing moves below the mouse
  const line = make('li', { role: 'none', class: 'pull-says', 'aria-hidden': 'true' });
  list.append(line);
  list.addEventListener('focusin', event => {
    const item = event.target.closest('[role^=menuitem]');
    if (item?.closest('[role=menu]') === list) line.textContent = item.dataset.says ?? '';
  });
}
