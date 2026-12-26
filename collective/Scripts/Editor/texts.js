// Returns the pieces of text in a range. They are split at its ends, so that they contain nothing else.
//
//     for (const text of texts(range)) …
const holders = 'ul, ol, menu, dl, table, thead, tbody, tfoot, tr, colgroup, details, figure, .columns, .gallery';

export default function texts(range) {
  let { startContainer: start, startOffset: from, endContainer: end, endOffset: to } = range;
  if (end.nodeType === 3 && to < end.length) end.splitText(to);
  if (start.nodeType === 3 && from > 0) {
    const rest = start.splitText(from);
    if (end === start) { end = rest; to -= from; }
    start = rest;
    from = 0;
  }
  const inside = document.createRange();
  inside.setStart(start, from);
  inside.setEnd(end, Math.min(to, end.nodeType === 3 ? end.length : end.childNodes.length));
  const root = inside.commonAncestorContainer;
  if (root.nodeType === 3) return root.length ? [root] : [];
  const found = [];
  const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const node = walker.currentNode;
    if (!node.length || !inside.intersectsNode(node) || (node === end && to === 0) || !node.parentElement.isContentEditable) continue;
    if (!node.data.trim() && node.parentElement.matches(holders)) continue;
    found.push(node);
  }
  return found;
}
