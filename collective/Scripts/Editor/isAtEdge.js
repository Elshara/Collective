// Tells whether the caret is at the very beginning or the very end of a block.
//
//     isAtEdge(paragraph, range, 'start')
export default function isAtEdge(block, now, edge) {
  const part = document.createRange();
  part.selectNodeContents(block);
  if (edge === 'start') part.setEnd(now.startContainer, now.startOffset); else part.setStart(now.endContainer, now.endOffset);
  const rest = part.cloneContents();
  // A box to tick stands in front of the text of an item; lists inside of it come after
  if (edge === 'end') for (const list of rest.querySelectorAll('ul, ol')) list.remove();
  return !rest.textContent.replace(/[\u200b]/g, '').replace(/^ $/, '') && !rest.querySelector('img, video, audio, hr, [data-keeps], table, input:not([type=checkbox])') && (edge === 'start' ? rest.querySelectorAll('br').length === 0 : rest.querySelectorAll('br').length < 2);
}
