// Puts an element around the marked text, or takes it away if everything has it already. Without marked text, what is typed
// next gets it.
//
//     mark('strong', 'b'): <p>He[ll]o</p>  →  <p>He<strong>[ll]</strong>o</p>
//     mark('strong', 'b'): <p>He<b>[ll]</b>o</p>  →  <p>He[ll]o</p>
//     mark('strong'): <p><strong>He[ll]o</strong></p>  →  <p><strong>He</strong>[ll]<strong>o</strong></p>
//     mark('em'): <p>a[b</p><p><strong>c</strong>d]e</p>  →  <p>a<em>[b</em></p><p><em><strong>c</strong>d]</em>e</p>
//     mark('span.spoiler'): <p>[a <strong>b</strong>]</p>  →  <p><span class="spoiler">[a <strong>b]</strong></span></p>
import around from './around.js';
import choose from './choose.js';
import isolate from './isolate.js';
import make from '../make.js';
import range from './range.js';
import runs from './runs.js';
import texts from './texts.js';
import unwrap from './unwrap.js';

export default function mark(editor, what, also = '', attributes = {}) {
  const [name, ...classes] = what.split('.');
  const selector = [what, also].filter(Boolean).join(', ');
  const create = () => make(name, { class: classes.join(' ') || null, ...attributes });
  const clear = node => { for (let element; (element = around(editor, node, selector));) { isolate(node, element); unwrap(element); } };
  const now = range(editor);
  if (now.collapsed) {
    // A character without any width holds the place until something is typed
    const holder = document.createTextNode('\u200b');
    const isOn = around(editor, now.startContainer, selector);
    if (isOn) { now.insertNode(holder); clear(holder); } else { const element = create(); element.append(holder); now.insertNode(element); }
    choose(editor, holder, 1);
    return;
  }
  const nodes = texts(now);
  if (!nodes.length) return;
  if (!Object.keys(attributes).length && nodes.every(node => around(editor, node, selector))) nodes.forEach(clear);
  else {
    if (Object.keys(attributes).length) nodes.forEach(clear);
    for (const run of runs(nodes.filter(node => !around(editor, node, selector)))) {
      const element = create();
      run[0].before(element);
      element.append(...run);
      for (const inner of element.querySelectorAll(selector)) unwrap(inner);
    }
  }
  choose(editor, nodes[0], 0, nodes.at(-1));
}
