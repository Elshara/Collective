// Deletes this part.
//
//     item_delete: <p>a</p><p>b[]</p>  →  <p>a[]</p>
//     item_delete: <ul><li>a[]</li></ul>  →  <p>[]<br></p>
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import part from '../Editor/part.js';
import make from '../make.js';

export default editor => change(editor, () => {
  const all = part(editor);
  if (!all.length) return;
  let next = all[0].previousElementSibling ?? all.at(-1).nextElementSibling;
  let frame = all[0].parentNode;
  for (const one of all) one.remove();
  editor.chosen = null;
  while (frame !== editor.page && !frame.childElementCount && !frame.textContent.trim()) { next = frame.previousElementSibling ?? frame.nextElementSibling; const gone = frame; frame = frame.parentNode; gone.remove(); }
  if (!next) { next = make('p', {}, make('br')); frame.append(next); choose(editor, next, 0); return; }
  const place = document.createRange();
  place.selectNodeContents(next);
  place.collapse(false);
  if (next.lastChild?.nodeType === 3) choose(editor, next.lastChild, next.lastChild.length); else choose(editor, place);
});
