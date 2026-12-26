// Marks a part of the text, or puts the caret somewhere.
//
//     choose(editor, range)    choose(editor, text, 3)    choose(editor, first, 0, last, 5)
export default function choose(editor, start, from = 0, end = null, to = null) {
  let range = start;
  if (!(start instanceof Range)) {
    range = document.createRange();
    range.setStart(start, from);
    if (end) range.setEnd(end, to ?? (end.nodeType === 3 ? end.length : end.childNodes.length)); else range.collapse(true);
  }
  editor.last = range.cloneRange();
  const chosen = getSelection();
  if (!editor.page.contains(document.activeElement)) editor.page.focus({ preventScroll: true });
  chosen.removeAllRanges();
  chosen.addRange(range);
}
