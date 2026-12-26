// Does something with the text and leaves marked what was marked before, even if elements around it are replaced.
//
//     keep(editor, () => rename(paragraph, 'h2'))
import choose from './choose.js';
import range from './range.js';

export default function keep(editor, work) {
  const now = range(editor);
  // Two signs that nobody sees hold the places
  const [start, end] = [document.createElement('i'), document.createElement('i')];
  start.dataset.place = end.dataset.place = '';
  const isPoint = now.collapsed;
  const last = now.cloneRange();
  last.collapse(false);
  if (!isPoint) last.insertNode(end);
  now.collapse(true);
  now.insertNode(start);
  let result;
  try { result = work(); } finally {
    const range = document.createRange();
    if (start.isConnected) { range.setStartBefore(start); start.remove(); } else range.setStart(editor.page, 0);
    if (!isPoint && end.isConnected) { range.setEndBefore(end); end.remove(); } else range.collapse(true);
    start.remove();
    end.remove();
    for (const place of [range.startContainer, range.endContainer]) if (place.nodeType === 1 && !place.childNodes.length && place !== editor.page) place.append(document.createElement('br'));
    choose(editor, range);
  }
  return result;
}
