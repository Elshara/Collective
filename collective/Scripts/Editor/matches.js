// Finds words in the text, also when only a part of them is bold or linked. Returns ranges.
//
//     matches(page, /roses?/gi)
import isBlock from './isBlock.js';

export default function matches(page, pattern, most = 2000) {
  const lines = [];
  let line = null;
  let home = null;
  const walker = document.createTreeWalker(page, NodeFilter.SHOW_TEXT);
  while (walker.nextNode()) {
    const node = walker.currentNode;
    if (!node.length || node.parentElement.closest('[data-keeps], .contents')) continue;
    let block = node.parentNode;
    while (block !== page && !isBlock(block)) block = block.parentNode;
    if (!line || block !== home) { line = { text: '', nodes: [] }; lines.push(line); home = block; }
    line.nodes.push([line.text.length, node]);
    line.text += node.data;
  }
  const found = [];
  for (const { text, nodes } of lines) {
    const place = at => { let last = nodes[0]; for (const one of nodes) { if (one[0] > at) break; last = one; } return [last[1], at - last[0]]; };
    for (const one of text.matchAll(pattern)) {
      if (!one[0]) continue;
      const range = document.createRange();
      range.setStart(...place(one.index));
      const [node, at] = place(one.index + one[0].length - 1);
      range.setEnd(node, at + 1);
      range.words = one;
      found.push(range);
      if (found.length >= most) return found;
    }
  }
  return found;
}
