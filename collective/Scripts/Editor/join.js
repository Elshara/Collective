// Deletes the border between two blocks, when the caret is at the beginning or the end of one. Says whether there was one.
//
//     join(-1): <p>ab</p><p>[]cd</p>  →  <p>ab[]cd</p>
//     join(1): <p>ab[]</p><p>cd</p>  →  <p>ab[]cd</p>
//     join(-1): <h2>[]ab</h2>  →  <p>[]ab</p>
//     join(-1): <ul><li>ab</li><li>[]cd</li></ul>  →  <ul><li>ab</li></ul><p>[]cd</p>
//     join(-1): <ul><li>ab</li></ul><p>[]cd</p>  →  <ul><li>ab[]cd</li></ul>
//     join(-1): <blockquote><p>[]ab</p><p>c</p></blockquote>  →  <p>[]ab</p><blockquote><p>c</p></blockquote>
//     join(-1): <p>ab</p><p>[]<br></p>  →  <p>ab[]</p>
//     join(1): <p>[]<br></p><h2>ab</h2>  →  <h2>[]ab</h2>
//     join(-1): <p>a[]b</p>  →  <p>a[]b</p>
import around from './around.js';
import blocks from './blocks.js';
import choose from './choose.js';
import higher from './higher.js';
import isAtEdge from './isAtEdge.js';
import isEmpty from './isEmpty.js';
import keep from './keep.js';
import range from './range.js';
import rename from './rename.js';

const lines = 'p, h1, h2, h3, h4, h5, h6, pre, li, dd, dt, summary, figcaption, address, td, th';

export default function join(editor, by) {
  const now = range(editor);
  const { page } = editor;
  if (editor.chosen?.isConnected) {
    // A whole piece is marked: it goes away
    const piece = around(editor, editor.chosen, 'figure') ?? editor.chosen;
    const place = document.createRange();
    place.setStartBefore(piece);
    piece.remove();
    editor.chosen = null;
    const [line] = blocks(editor, place);
    if (line) { if (isEmpty(line) && !line.querySelector('br')) line.append(document.createElement('br')); }
    choose(editor, place);
    return true;
  }
  if (!now.collapsed) return false;
  const [block] = blocks(editor, now);
  if (!block || !isAtEdge(block, now, by < 0 ? 'start' : 'end')) return false;
  const cell = around(editor, block, 'td, th');
  if (cell && (block === cell || (by < 0 ? cell.firstElementChild : cell.lastElementChild) === block)) return true;
  const item = around(editor, block, 'li');
  if (by < 0) {
    if (item && (block === item || item.firstElementChild === block)) { higher(editor); return true; }
    if (block.matches('h1, h2, h3, h4, h5, h6, pre, address, dt, dd, .lead, .drop-cap') && !block.matches('dt, dd')) { keep(editor, () => rename(block, 'p')); return true; }
    if (parseFloat(block.style.marginInlineStart) > 0) { higher(editor); return true; }
    if (block.matches('summary, figcaption, caption')) return true;
  }
  // The neighbour can be inside of a list or a box, or outside of the one in which the caret is
  let one = block;
  const side = by < 0 ? 'previousElementSibling' : 'nextElementSibling';
  while (one !== page && !one[side]) one = one.parentNode;
  const frame = block.parentNode;
  if (by < 0 && !block.previousElementSibling && frame !== page && frame.matches('blockquote, aside, section, article, div:not(.columns > div)')) { keep(editor, () => { frame.before(block); if (!frame.children.length) frame.remove(); }); return true; }
  if (one === page) return true;
  let other = one[side];
  if (other.matches('hr, figure, table, .object, video, audio, img, .gallery, .columns')) {
    if (isEmpty(block) && !block.matches('li, td, th')) block.remove();
    const whole = document.createRange();
    whole.selectNode(other.matches('figure') ? other.querySelector('img, video, audio, .object') ?? other : other);
    if (other.matches('hr') && by < 0) { other.remove(); return true; }
    choose(editor, whole);
    return true;
  }
  while (!other.matches(lines) || other.querySelector(':scope > :is(p, ul, ol)')) {
    const inner = by < 0 ? other.lastElementChild : other.firstElementChild;
    if (!inner || !inner.isContentEditable) break;
    other = inner;
  }
  const [first, second] = by < 0 ? [other, block] : [block, other];
  // An empty line simply goes away
  if (isEmpty(first) && first.localName !== 'li' && by > 0) { first.remove(); choose(editor, second.firstChild?.nodeType === 3 ? second.firstChild : second, 0); return true; }
  for (const line of [first, second]) { const last = line.lastChild; if (last?.localName === 'br') last.remove(); }
  const place = document.createRange();
  place.selectNodeContents(first);
  place.collapse(false);
  const [node, at] = first.lastChild?.nodeType === 3 ? [first.lastChild, first.lastChild.length] : [first, first.childNodes.length];
  const list = second.localName === 'li' ? second.parentNode : null;
  first.append(...second.childNodes);
  let parent = second.parentNode;
  second.remove();
  while (parent !== page && !parent.childElementCount && !parent.textContent.trim()) { const gone = parent; parent = parent.parentNode; gone.remove(); }
  if (list && !list.childElementCount) list.remove();
  if (!first.childNodes.length) first.append(document.createElement('br'));
  choose(editor, node, at);
  return true;
}
