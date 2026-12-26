// Deletes what is marked, and joins what is left of the first and the last paragraph.
//
//     erase(): <p>a[b</p><p>c]d</p>  →  <p>a[]d</p>
//     erase(): <p>[ab]</p>  →  <p>[]<br></p>
import around from './around.js';
import choose from './choose.js';
import isEmpty from './isEmpty.js';
import range from './range.js';

const lines = 'p, h1, h2, h3, h4, h5, h6, pre, li, dt, dd, td, th, summary, figcaption, address, blockquote, div';

export default function erase(editor, now = range(editor)) {
  if (now.collapsed) return;
  const first = around(editor, now.startContainer, lines);
  const last = around(editor, now.endContainer, lines);
  now.deleteContents();
  if (first && last && first !== last && last.isConnected && !first.contains(last) && !last.contains(first) && !last.matches('td, th') && !first.matches('td, th')) {
    const place = document.createRange();
    place.selectNodeContents(first);
    place.collapse(false);
    const { startContainer, startOffset } = place;
    first.append(...last.childNodes);
    let parent = last.parentNode;
    last.remove();
    while (parent !== editor.page && !parent.childNodes.length) { const gone = parent; parent = parent.parentNode; gone.remove(); }
    now.setStart(startContainer, startOffset);
    now.collapse(true);
  }
  if (first?.isConnected && isEmpty(first)) { first.replaceChildren(document.createElement('br')); now.setStart(first, 0); now.collapse(true); }
  choose(editor, now);
}
