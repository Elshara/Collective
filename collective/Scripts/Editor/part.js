// Returns the part that is moved, copied or deleted as a whole: the item, the row, or the paragraph with its box.
//
//     part(editor)
import around from './around.js';
import range from './range.js';
import row from './row.js';

export default function part(editor) {
  const now = range(editor);
  const { startContainer: node } = now;
  if (editor.chosen?.isConnected) return [around(editor, editor.chosen, 'figure') ?? editor.chosen];
  const [cell, item] = [around(editor, node, 'td, th'), around(editor, node, 'li')];
  if (item && (!cell || cell.contains(item))) return [item];
  if (cell) return [cell.parentNode];
  if (now.collapsed) { let one = node.nodeType === 1 && node === editor.page ? node.childNodes[now.startOffset] : node; while (one && one.parentNode !== editor.page && !one.parentNode.matches('blockquote, aside, details, section, article, .columns > div')) one = one.parentNode; return one && one.localName !== 'summary' ? [one] : []; }
  return row(editor);
}
