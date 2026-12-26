// Puts a copy of this part below it.
//
//     item_copy: <ul><li>a[]</li></ul>  →  <ul><li>a</li><li>a[]</li></ul>
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import part from '../Editor/part.js';

export default editor => change(editor, () => {
  const all = part(editor);
  if (!all.length) return;
  const copies = all.map(one => one.cloneNode(true));
  for (const copy of copies) for (const one of [copy, ...copy.querySelectorAll('[id]')]) one.removeAttribute('id');
  all.at(-1).after(...copies);
  const place = document.createRange();
  place.selectNodeContents(copies.at(-1));
  place.collapse(false);
  const last = copies.at(-1).lastChild;
  if (last?.nodeType === 3) choose(editor, last, last.length); else choose(editor, place);
});
