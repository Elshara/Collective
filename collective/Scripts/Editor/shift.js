// Moves the part with the caret up or down. At the end of a box or a list it leaves it.
//
//     shift(1): <p>a[]</p><p>b</p>  →  <p>b</p><p>a[]</p>
//     shift(-1): <ul><li>a</li><li>b[]</li></ul>  →  <ul><li>b[]</li><li>a</li></ul>
//     shift(-1): <blockquote><p>a[]</p><p>b</p></blockquote>  →  <p>a[]</p><blockquote><p>b</p></blockquote>
import keep from './keep.js';
import part from './part.js';

export default function shift(editor, by) {
  const all = part(editor);
  if (!all.length) return;
  keep(editor, () => {
    const edge = by < 0 ? all[0] : all.at(-1);
    let next = by < 0 ? edge.previousElementSibling : edge.nextElementSibling;
    if (next?.localName === 'summary') next = null;
    if (next) { if (by < 0) next.before(...all); else next.after(...all); return; }
    const frame = edge.parentNode;
    if (edge.localName === 'tr') { const group = by < 0 ? frame.previousElementSibling : frame.nextElementSibling; if (group?.localName === 'tbody') { if (by < 0) group.append(...all); else group.prepend(...all); } return; }
    if (frame === editor.page || edge.localName === 'li') return;
    if (by < 0) frame.before(...all); else frame.after(...all);
    if (!frame.children.length) frame.remove();
  });
  getSelection().anchorNode?.parentElement?.scrollIntoView({ block: 'nearest' });
}
