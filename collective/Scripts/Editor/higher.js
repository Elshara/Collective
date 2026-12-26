// Moves the touched items one level further out. Items of the outermost level become paragraphs.
//
//     higher(): <ul><li>a<ul><li>b[]</li><li>c</li></ul></li></ul>  →  <ul><li>a</li><li>b[]<ul><li>c</li></ul></li></ul>
//     higher(): <ul><li>a[]</li></ul>  →  <p>a[]</p>
//     higher(): <p style="margin-inline-start: 2em;">a[]</p>  →  <p>a[]</p>
import around from './around.js';
import blocks from './blocks.js';
import keep from './keep.js';
import release from './release.js';

export default function higher(editor) {
  keep(editor, () => {
    const seen = new Set();
    for (const one of blocks(editor)) {
      const item = around(editor, one, 'li');
      if (!item) {
        const left = (parseFloat(one.style.marginInlineStart) || 0) - 2;
        one.style.marginInlineStart = left > 0 ? `${left}em` : '';
        if (!one.getAttribute('style')) one.removeAttribute('style');
        continue;
      }
      if (seen.has(item)) continue;
      seen.add(item);
      const list = item.parentNode;
      const outer = list.parentNode.closest('li');
      if (!outer || !editor.page.contains(outer)) { release(item); continue; }
      const after = [...list.children].slice([...list.children].indexOf(item) + 1);
      if (after.length) { const rest = list.cloneNode(false); rest.removeAttribute('id'); rest.append(...after); item.append(rest); }
      outer.after(item);
      if (!list.children.length) list.remove();
    }
  });
}
