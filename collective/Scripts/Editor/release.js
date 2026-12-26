// Takes an item out of its list; its contents become paragraphs.
//
//     release(item)
import isBlock from './isBlock.js';
import isolate from './isolate.js';
import make from '../make.js';

export default function release(item) {
  const list = isolate(item, item.parentNode);
  item.querySelector(':scope > input[type=checkbox]')?.remove();
  const made = [];
  let line = null;
  for (const node of [...item.childNodes]) {
    if (isBlock(node)) { made.push(node); line = null; continue; }
    if (!line) { if (node.nodeType === 3 && !node.data.trim() && !node.data.includes('\u200b') && item.childNodes.length > 1) continue; line = make('p'); made.push(line); }
    line.append(node);
  }
  if (!made.length) made.push(make('p', {}, make('br')));
  if (made[0].firstChild?.nodeType === 3) made[0].firstChild.data = made[0].firstChild.data.replace(/^ /, '');
  list.replaceWith(...made);
  return made;
}
