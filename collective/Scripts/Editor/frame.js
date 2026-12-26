// Puts a box around the touched paragraphs: a quotation, a tip, a folded text. If they are in one already, it goes away; if
// it is of another kind, it changes.
//
//     frame('blockquote'): <p>a[]</p>  →  <blockquote><p>a[]</p></blockquote>
//     frame('blockquote'): <blockquote><p>a[]</p><p>b</p></blockquote>  →  <p>a[]</p><p>b</p>
//     frame('aside.box.tip'): <p>[a</p><ul><li>b]</li></ul><p>c</p>  →  <aside class="box tip"><p>[a</p><ul><li>b]</li></ul></aside><p>c</p>
//     frame('aside.box.warn'): <aside class="box tip"><p>a[]</p></aside>  →  <aside class="box warn"><p>a[]</p></aside>
//     frame('details'): <p>a[]</p>  →  <details open=""><summary>Show more</summary><p>a[]</p></details>
//     frame('blockquote'): <ul><li>a[]</li></ul>  →  <ul><li><blockquote><p>a[]</p></blockquote></li></ul>
import around from './around.js';
import keep from './keep.js';
import make from '../make.js';
import range from './range.js';
import rename from './rename.js';
import row from './row.js';
import t from '../t.js';
import unwrap from './unwrap.js';

export default function frame(editor, what) {
  const [name, ...classes] = what.split('.');
  const kind = classes[0] === 'box' ? 'aside.box' : (name === 'blockquote' ? 'blockquote' : what);
  keep(editor, () => {
    const there = around(editor, range(editor).startContainer, kind);
    if (there) {
      if (there.className !== classes.join(' ')) { there.className = classes.join(' '); if (!there.className) there.removeAttribute('class'); return; }
      const title = there.querySelector(':scope > summary');
      if (title) rename(title, 'p');
      unwrap(there);
      return;
    }
    const all = row(editor);
    if (!all.length) return;
    const box = make(name, { class: classes.join(' ') || null, open: name === 'details' });
    all[0].before(box);
    box.append(...all);
    if (name === 'details') box.prepend(make('summary', {}, t('Show more')));
  });
}
