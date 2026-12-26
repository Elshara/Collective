// Sorts the items of a list; again: the other way round.
//
//     sort_list: <ul><li>b[]</li><li>a</li></ul>  →  <ul><li>a</li><li>b[]</li></ul>
import around from '../Editor/around.js';
import change from '../Editor/change.js';
import keep from '../Editor/keep.js';
import range from '../Editor/range.js';

export default editor => change(editor, () => {
  const list = around(editor, range(editor).startContainer, 'li')?.parentNode;
  if (!list) return;
  const items = [...list.children];
  const text = item => { const copy = item.cloneNode(true); for (const inner of copy.querySelectorAll('ul, ol')) inner.remove(); return copy.textContent.trim(); };
  const order = new Intl.Collator(document.documentElement.lang || 'en', { numeric: true, sensitivity: 'base' });
  const sorted = [...items].sort((a, b) => order.compare(text(a), text(b)));
  if (sorted.every((item, n) => item === items[n])) sorted.reverse();
  keep(editor, () => list.append(...sorted));
});
