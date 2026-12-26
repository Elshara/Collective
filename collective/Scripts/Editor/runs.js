// Puts pieces of text together that stand next to each other: whole elements where all of their text is meant, and rows of
// neighbours. Each row can then get one element around it.
//
//     for (const run of runs(texts(range))) run[0].before(element), element.append(...run);
import isBlock from './isBlock.js';

export default function runs(nodes) {
  const meant = new Set(nodes);
  for (const node of nodes) {
    let one = node.parentNode;
    while (one && !isBlock(one) && one.isContentEditable && [...one.childNodes].every(child => meant.has(child) || (child.nodeType === 3 && !child.length))) { meant.add(one); one = one.parentNode; }
  }
  const rows = [];
  const seen = new Set();
  for (const node of nodes) {
    let one = node;
    while (meant.has(one.parentNode)) one = one.parentNode;
    if (seen.has(one)) continue;
    seen.add(one);
    const last = rows.at(-1)?.at(-1);
    let next = last?.nextSibling;
    while (next && next !== one && next.nodeType === 3 && !next.length) next = next.nextSibling;
    if (next === one) rows.at(-1).push(one); else rows.push([one]);
  }
  return rows;
}
