// Puts what is marked on the clipboard: as HTML that keeps everything, and as plain text for other programs.
//
//     copyOut(editor, event.clipboardData, false)
import change from './change.js';
import erase from './erase.js';
import isBlock from './isBlock.js';
import join from './join.js';
import range from './range.js';
import undress from './undress.js';

export const sign = '<!--collective-->';

export default function copyOut(editor, clipboard, isCut) {
  const now = range(editor);
  if (now.collapsed || !clipboard) return false;
  const part = document.createElement('div');
  part.append(now.cloneContents());
  // A part of a list or a table takes its frame along
  let node = now.commonAncestorContainer;
  if (node.nodeType === 3) node = node.parentNode;
  if (node.matches('ul, ol, table, thead, tbody, tr, dl') && editor.page.contains(node)) {
    for (let one = node; one.matches('ul, ol, table, thead, tbody, tr, dl'); one = one.parentNode) { const frame = one.cloneNode(false); frame.append(...part.childNodes); part.append(frame); if (one.matches('table, ul, ol, dl')) break; }
  }
  const html = undress(part).innerHTML;
  const lines = [];
  const walk = element => {
    for (const one of element.childNodes) {
      if (one.nodeType === 3) lines.push(one.data); else if (one.localName === 'br') lines.push('\n'); else if (one.matches?.('td, th')) { walk(one); lines.push(one.nextElementSibling ? '\t' : ''); } else if (one.nodeType === 1) { walk(one); if (isBlock(one) && !/\n\n$/.test(lines.join('').slice(-2))) lines.push(one.matches('li, tr, dt, dd') ? '\n' : '\n\n'); }
    }
  };
  walk(part);
  clipboard.setData('text/html', sign + html);
  clipboard.setData('text/plain', lines.join('').replace(/\n{3,}/g, '\n\n').trim() || html);
  if (isCut) change(editor, () => { if (editor.chosen?.isConnected) join(editor, -1); else erase(editor, now); });
  return true;
}
