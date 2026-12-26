// Makes the touched paragraphs headings, or something else. If they are that already, they become normal text again.
//
//     block('h2'): <p>a[]</p>  →  <h2>a[]</h2>
//     block('h2'): <h2>a[]</h2>  →  <p>a[]</p>
//     block('p.lead'): <p>[a</p><h3>b]</h3>  →  <p class="lead">[a</p><p class="lead">b]</p>
//     block('h3'): <ul><li>a <strong>b[]</strong></li></ul>  →  <ul><li><h3>a <strong>b[]</strong></h3></li></ul>
//     block('pre'): <p>a<br>b[]</p>  →  <pre>a\nb[]</pre>
//     block('p'): <pre>a\nb[]</pre>  →  <p>a<br>b[]</p>
import blocks from './blocks.js';
import isBlock from './isBlock.js';
import keep from './keep.js';
import make from '../make.js';
import rename from './rename.js';

const holders = 'li, td, th, dd, div, blockquote, aside, section, article, details, figure, address';
const fixed = 'summary, caption, figcaption, dt, legend';

export default function block(editor, what) {
  const [name, ...classes] = what.split('.');
  const isIt = one => one.localName === name && one.className === classes.join(' ');
  keep(editor, () => {
    const all = blocks(editor).filter(one => !one.matches(fixed));
    const to = all.length && all.every(isIt) ? 'p' : what;
    for (const one of all) {
      if (!one.matches(holders)) { rename(one, to); continue; }
      // The text stands directly in an item or a cell: its line gets the element
      const line = [...one.childNodes].filter(node => !isBlock(node));
      if (!line.length || to === 'p') continue;
      const made = make(name, { class: classes.join(' ') || null });
      line[0].before(made);
      made.append(...line);
    }
  });
}
