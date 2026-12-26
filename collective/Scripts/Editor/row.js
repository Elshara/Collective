// Returns the blocks next to each other that contain everything that is marked. A list or a table counts as one block.
//
//     const [first, ...others] = row(editor)
import isBlock from './isBlock.js';
import range from './range.js';
import make from '../make.js';

const rooms = 'li, td, th, dd, blockquote, aside, div, section, article, details, figure, fieldset, header, footer, main, nav';

export default function row(editor, now = range(editor)) {
  const { page } = editor;
  let room = now.commonAncestorContainer;
  while (room !== page && !(room.nodeType === 1 && room.matches(rooms))) room = room.parentNode;
  // Text that stands directly in an item or a cell gets a paragraph
  if (![...room.children].some(isBlock) && room !== page) { const line = make('p'); line.append(...room.childNodes); room.append(line); }
  const child = (node, at, isEnd) => {
    if (node === room) return room.childNodes[isEnd ? Math.max(0, at - 1) : Math.min(at, room.childNodes.length - 1)];
    while (node.parentNode !== room) node = node.parentNode;
    return node;
  };
  const first = child(now.startContainer, now.startOffset, false);
  const last = child(now.endContainer, now.endOffset, !now.collapsed);
  const all = [];
  for (let one = first; one; one = one.nextSibling) { if (one.nodeType === 1 || one.data?.trim()) all.push(one); if (one === last) break; }
  return all.filter(one => one.localName !== 'summary');
}
