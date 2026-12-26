// Brings order into the page after something has changed: every line stands in a paragraph, nothing useless is left.
//
//     tidy(editor)
import choose from './choose.js';
import contents from './contents.js';
import isBlock from './isBlock.js';
import make from '../make.js';
import notes from './notes.js';

export default function tidy(editor) {
  const { page } = editor;
  const chosen = getSelection();
  const place = chosen.rangeCount && page.contains(chosen.anchorNode) ? [chosen.anchorNode, chosen.anchorOffset, chosen.focusNode, chosen.focusOffset] : null;
  let hasMoved = false;
  // Text that stands loose gets a paragraph
  let line = null;
  for (const node of [...page.childNodes]) {
    if (node.nodeType === 8) { node.remove(); continue; }
    if (isBlock(node) || (node.nodeType === 1 && node.matches('div.object, video, audio, img, iframe'))) { line = null; if (node.localName === 'div' && !node.attributes.length) { const made = make('p'); made.append(...node.childNodes); node.replaceWith(made); hasMoved = true; } continue; }
    if (node.nodeType === 3 && !node.data.trim() && !line) { node.remove(); continue; }
    if (!line) { line = make('p'); node.before(line); }
    line.append(node);
    hasMoved = true;
  }
  // Lists stand in items, not next to them
  for (const list of page.querySelectorAll('ul > ul, ul > ol, ol > ul, ol > ol')) { const before = list.previousElementSibling; if (before?.localName === 'li') before.append(list); else { const item = make('li'); list.before(item); item.append(list); } hasMoved = true; }
  for (const empty of page.querySelectorAll('ul:empty, ol:empty, dl:empty, tbody:empty, tr:empty, details > summary:empty')) { if (empty.localName === 'summary') empty.append(make('br')); else empty.remove(); }
  for (const text of page.querySelectorAll('figure')) for (const node of [...text.childNodes]) if (node.nodeType === 3 && node.data.trim()) { const made = make('p', {}, node.data); text.after(made); node.remove(); hasMoved = true; }
  for (const mark of page.querySelectorAll('strong:empty, em:empty, u:empty, s:empty, code:empty, span:empty:not([id]), a:empty')) if (!mark.closest('[data-keeps], .object')) mark.remove();
  // What holds a place without any width is no longer needed when there is something else
  if (!place || place[0].nodeType !== 3 || place[0].data !== '\u200b') {
    const walker = document.createTreeWalker(page, NodeFilter.SHOW_TEXT);
    const holders = [];
    while (walker.nextNode()) if (walker.currentNode.data.includes('\u200b')) holders.push(walker.currentNode);
    for (const node of holders) {
      const isHere = place && place[0] === node;
      if (isHere && node.data.length === 1) continue;
      const at = node.data.indexOf('\u200b');
      node.data = node.data.replace(/\u200b/g, '');
      if (isHere) { place[1] = Math.min(node.length, place[1] - (place[1] > at ? 1 : 0)); if (place[2] === node) place[3] = Math.min(node.length, place[3] - (place[3] > at ? 1 : 0)); hasMoved = true; }
    }
  }
  notes(editor);
  contents(editor);
  if (!page.childNodes.length) { const first = make('p', {}, make('br')); page.append(first); if (page.contains(document.activeElement) || place) choose(editor, first, 0); return; }
  if (hasMoved && place && page.contains(place[0]) && page.contains(place[2])) {
    const size = node => (node.nodeType === 3 ? node.length : node.childNodes.length);
    chosen.setBaseAndExtent(place[0], Math.min(place[1], size(place[0])), place[2], Math.min(place[3], size(place[2])));
  }
}
