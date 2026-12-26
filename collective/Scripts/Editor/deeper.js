// Moves the touched items one level further in, or paragraphs a bit to the side.
//
//     deeper(): <ul><li>a</li><li>b[]</li><li>c</li></ul>  →  <ul><li>a<ul><li>b[]</li></ul></li><li>c</li></ul>
//     deeper(): <ul><li>a<ul><li>b</li></ul></li><li>c[]</li></ul>  →  <ul><li>a<ul><li>b</li><li>c[]</li></ul></li></ul>
//     deeper(): <ul><li>a[]</li></ul>  →  <ul><li>a[]</li></ul>
//     deeper(): <p>a[]</p>  →  <p style="margin-inline-start: 2em;">a[]</p>
import around from './around.js';
import blocks from './blocks.js';
import keep from './keep.js';

export default function deeper(editor) {
  keep(editor, () => {
    const seen = new Set();
    for (const one of blocks(editor)) {
      const item = around(editor, one, 'li');
      if (!item) { one.style.marginInlineStart = `${(parseFloat(one.style.marginInlineStart) || 0) + 2}em`; continue; }
      if (seen.has(item) || [...seen].some(other => other.contains(item))) continue;
      seen.add(item);
      const before = item.previousElementSibling;
      if (!before) continue;
      const list = item.parentNode;
      let inner = before.lastElementChild;
      if (inner?.localName !== list.localName) { inner = list.cloneNode(false); inner.removeAttribute('id'); inner.removeAttribute('start'); before.append(inner); }
      inner.append(item);
    }
  });
}
