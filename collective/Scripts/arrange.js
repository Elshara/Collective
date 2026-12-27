// Puts ideas into another order: by dragging them, or with the arrow keys on their handle. If there are several lists in the
// box, such as what is open and what is done, each one has an order of its own.
import icon from './icon.js';
import load from './load.js';
import make from './make.js';
import refresh from './refresh.js';
import t from './t.js';
import tell from './tell.js';

export default function arrange(box) {
  const all = [...box.querySelectorAll('[data-idea]')].filter(one => { const outer = one.parentElement.closest('[data-idea]'); return !outer || !box.contains(outer); });
  for (const list of new Set(all.map(one => one.parentElement))) sort(list, box.dataset.in);
}

function sort(list, holder) {
  const items = () => [...list.children].filter(one => one.dataset.idea);
  if (items().length < 2) return;
  const isRow = getComputedStyle(list).display === 'grid' || getComputedStyle(list).display === 'flex';
  let dragged = null;
  let was = [];
  const keep = async one => {
    const all = items();
    if (all.every((other, n) => other === was[n])) return;
    const next = all[all.indexOf(one) + 1];
    const body = new FormData();
    // The last one here is not always the last of all: there may be more on the next page
    const near = next ? { before: next.dataset.idea } : { after: all[all.length - 2]?.dataset.idea ?? 0 };
    for (const [key, value] of Object.entries({ about: one.dataset.idea, in: holder, ...near })) body.append(key, value);
    let answer;
    try { answer = await load('/do/arrange', { body }); } catch { list.append(...was); return; }
    tell(answer.ok ? t('The order has changed') : answer.message ?? answer.error, { bad: !answer.ok, ways: answer.ways });
    if (!answer.ok) refresh();
  };
  for (const one of items()) {
    const handle = make('button', { type: 'button', class: 'arrange-handle', 'aria-label': t('Move “{title}”: use the arrow keys, or drag it', { title: (one.querySelector('[rel~=bookmark]')?.textContent ?? one.querySelector('[aria-label]')?.getAttribute('aria-label') ?? one.textContent).trim().slice(0, 60) }), draggable: 'true' }, icon('grip'));
    handle.addEventListener('click', event => { event.preventDefault(); event.stopPropagation(); });
    handle.addEventListener('keydown', event => {
      const by = { ArrowUp: -1, ArrowLeft: isRow && document.dir === 'rtl' ? 1 : -1, ArrowDown: 1, ArrowRight: isRow && document.dir === 'rtl' ? -1 : 1 }[event.key];
      if (!by) return;
      event.preventDefault();
      was = items();
      const other = was[was.indexOf(one) + by];
      if (!other) return;
      if (by < 0) other.before(one); else other.after(one);
      handle.focus();
      clearTimeout(handle.clock);
      handle.clock = setTimeout(() => { was = []; keep(one); }, 700);
    });
    one.classList.add('is-arranged');
    (one.querySelector(':scope > .tile-body > .tile-foot') ?? one).prepend(handle);
    const start = event => { dragged = one; was = items(); event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', one.textContent.trim().slice(0, 100)); event.dataTransfer.setDragImage(one, 12, 12); setTimeout(() => one.classList.add('is-dragged')); };
    // A picture can be taken hold of anywhere
    (one.matches('.picture') ? one : handle).addEventListener('dragstart', start);
    one.addEventListener('dragend', () => { one.classList.remove('is-dragged'); if (dragged) keep(one); dragged = null; });
  }
  list.addEventListener('dragover', event => {
    if (!dragged) return;
    event.preventDefault();
    const over = event.target.closest('.is-arranged');
    if (!over || over === dragged || over.parentElement !== dragged.parentElement) return;
    const { left, top, width, height } = over.getBoundingClientRect();
    const isAfter = isRow && width < list.clientWidth * .8 ? (event.clientX > left + width / 2) !== (document.dir === 'rtl') : event.clientY > top + height / 2;
    if (isAfter) over.after(dragged); else over.before(dragged);
  });
  list.addEventListener('drop', event => { if (dragged) event.preventDefault(); });
}
