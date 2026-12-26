// Puts HTML where the caret is, or in the place of what is marked. Blocks split the paragraph. The caret goes behind it, or
// to where "{}" stands in it.
//
//     insert('<b>x</b>'): <p>a[c]b</p>  →  <p>a<b>x</b>[]b</p>
//     insert('<hr>'): <p>a[]b</p>  →  <p>a</p><hr><p>[]b</p>
//     insert('<hr>'): <p>a[]</p>  →  <p>a</p><hr><p>[]<br></p>
//     insert('<h2>x</h2><p>y</p>'): <p>[]<br></p><p>b</p>  →  <h2>x</h2><p>y[]</p><p>b</p>
//     insert('<ul><li>{}</li></ul>'): <p>[a]</p>  →  <ul><li>a[]</li></ul>
//     insert('<ul><li>x</li></ul>'): <p>[]<br></p>  →  <ul><li>x[]</li></ul>
//     insert('<p>x</p>'): <table><tbody><tr><td>a[]</td></tr></tbody></table>  →  <table><tbody><tr><td>a<p>x[]</p></td></tr></tbody></table>
import around from './around.js';
import blocks from './blocks.js';
import choose from './choose.js';
import dress from './dress.js';
import erase from './erase.js';
import isBlock from './isBlock.js';
import isEmpty from './isEmpty.js';
import make from '../make.js';
import range from './range.js';
import splitAt from './splitAt.js';

export default function insert(editor, html) {
  const template = document.createElement('template');
  template.innerHTML = html;
  const part = template.content;
  dress(editor, part);
  let now = range(editor);
  // What is marked goes to the place that is left for it
  const walker = document.createTreeWalker(part, NodeFilter.SHOW_TEXT);
  let slot = null;
  while (!slot && walker.nextNode()) if (walker.currentNode.data.includes('{}')) slot = walker.currentNode;
  const nodes = [...part.childNodes];
  if (!nodes.length) return;
  let inner = null;
  if (slot) {
    const at = slot.data.indexOf('{}');
    slot.splitText(at + 2);
    slot.deleteData(at, 2);
    if (!now.collapsed) inner = now.cloneContents();
  }
  if (!now.collapsed) { erase(editor, now); now = range(editor); }
  if (nodes.some(isBlock)) {
    const [here] = blocks(editor, now);
    if (!here) editor.page.append(part);
    else if (here.matches('p, h1, h2, h3, h4, h5, h6, pre, address')) {
      if (isEmpty(here)) here.replaceWith(part);
      else {
        const rest = splitAt(here, now);
        here.after(part);
        if (isEmpty(here)) here.remove();
        if (isEmpty(rest)) rest.remove();
      }
    } else now.insertNode(part);
  } else now.insertNode(part);
  const last = nodes.at(-1);
  // Something that is no text needs a line after it, so that one can go on writing
  const isThing = last.nodeType === 1 && isBlock(last) && (last.matches('hr, figure, table, .object, .gallery, .columns, .contents, aside, details') || !last.isContentEditable);
  let next = isThing ? last.nextElementSibling : null;
  if (isThing && !next && (last.parentNode === editor.page || !around(editor, last, 'td, th, li'))) { next = make('p', {}, make('br')); last.after(next); }
  if (slot) {
    // The next words are an example: they are marked, so that one writes over them
    let example = null;
    if (inner) { const seek = document.createTreeWalker(editor.page, NodeFilter.SHOW_TEXT); seek.currentNode = slot; while (!example && seek.nextNode() && nodes.some(one => one.contains(seek.currentNode))) if (seek.currentNode.data.trim()) example = seek.currentNode; }
    if (inner) { const text = [...inner.childNodes].some(isBlock) ? [...inner.childNodes].flatMap((node, n) => [n ? make('br') : null, ...(isBlock(node) ? node.childNodes : [node])]).filter(Boolean) : [...inner.childNodes]; slot.after(...text); if (text.length) slot = text.at(-1); }
    if (example) { choose(editor, example, 0, example); return nodes; }
    const place = document.createRange();
    if (slot.nodeType === 3) place.setStart(slot, slot.length); else place.selectNodeContents(slot);
    if (isEmpty(slot.parentElement) && !slot.parentElement.querySelector('br')) slot.after(make('br'));
    place.collapse(slot.nodeType === 3);
    choose(editor, place);
    return nodes;
  }
  const place = document.createRange();
  if (isThing) { if (next) place.setStart(next, 0); else place.setStartAfter(last); place.collapse(true); } else if (last.nodeType === 1 && isBlock(last)) {
    // The end of a list is the end of its last item
    let inside = last;
    while (inside.lastElementChild && isBlock(inside.lastElementChild) && inside.lastElementChild.isContentEditable) inside = inside.lastElementChild;
    place.selectNodeContents(inside);
    if (isEmpty(inside)) place.collapse(true); else place.collapse(false);
  } else { place.setStartAfter(last); place.collapse(true); }
  choose(editor, place);
  return nodes;
}
