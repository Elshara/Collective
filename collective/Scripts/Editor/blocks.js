// Returns the smallest blocks that are touched by what is marked: paragraphs, headings, items of lists, cells.
//
//     for (const block of blocks(editor)) block.style.textAlign = 'center';
import isBlock from './isBlock.js';
import range from './range.js';

const holders = 'ul, ol, menu, dl, table, thead, tbody, tfoot, tr, colgroup';

export default function blocks(editor, now = range(editor)) {
  const { page } = editor;
  const found = new Set();
  const add = node => {
    let one = node;
    while (one !== page && !isBlock(one)) one = one.parentNode;
    if (one !== page && !one.matches(holders) && one.isContentEditable) found.add(one);
  };
  if (now.collapsed) {
    const { startContainer: node, startOffset: at } = now;
    add(node.nodeType === 1 ? node.childNodes[at] ?? node.childNodes[at - 1] ?? node : node);
    if (!found.size) add(node);
    return [...found];
  }
  const root = now.commonAncestorContainer;
  if (root.nodeType === 3) { add(root); return [...found]; }
  const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT);
  while (walker.nextNode()) {
    const node = walker.currentNode;
    if (!now.intersectsNode(node) || (node === now.endContainer && now.endOffset === 0 && found.size)) continue;
    if (node.nodeType === 3 ? node.data.trim() || !node.parentElement.matches(holders) && node.length && !isBlock(node.parentElement) : node.matches('br, img, input, math, [data-keeps]')) add(node);
  }
  if (!found.size) add(now.startContainer);
  return [...found];
}
