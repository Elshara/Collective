// Gives the marked text a property of its look, such as a colour. Without a value, the property goes away.
//
//     style('color', 'red'): <p>He[ll]o</p>  →  <p>He<span style="color: red;">[ll]</span>o</p>
//     style('color', 'blue'): <p><span style="color: red;">He[ll]o</span></p>  →  <p><span style="color: red;">He</span><span style="color: blue;">[ll]</span><span style="color: red;">o</span></p>
//     style('color', ''): <p><span style="color: red;">[Hello]</span></p>  →  <p>[Hello]</p>
//     style('color', 'red'): <p><span style="font-size: 2em;">[a]</span></p>  →  <p><span style="font-size: 2em; color: red;">[a]</span></p>
import around from './around.js';
import choose from './choose.js';
import isolate from './isolate.js';
import make from '../make.js';
import range from './range.js';
import runs from './runs.js';
import texts from './texts.js';
import unwrap from './unwrap.js';

export default function style(editor, property, value) {
  const now = range(editor);
  if (now.collapsed) {
    if (!value) return;
    const holder = document.createTextNode('\u200b');
    const element = make('span', {}, holder);
    element.style.setProperty(property, value);
    now.insertNode(element);
    choose(editor, holder, 1);
    return;
  }
  const nodes = texts(now);
  if (!nodes.length) return;
  for (const node of nodes) {
    for (let span = around(editor, node, 'span[style]'); span; span = around(editor, span.parentNode, 'span[style]')) {
      if (!span.style.getPropertyValue(property)) continue;
      isolate(node, span);
      span.style.removeProperty(property);
      if (!span.getAttribute('style')) span.removeAttribute('style');
      if (!span.attributes.length) { unwrap(span); span = node; }
    }
  }
  if (value) for (const run of runs(nodes)) {
    let element = run.length === 1 && run[0].localName === 'span' ? run[0] : null;
    if (!element) { element = make('span'); run[0].before(element); element.append(...run); }
    element.style.setProperty(property, value);
  }
  choose(editor, nodes[0], 0, nodes.at(-1));
}
