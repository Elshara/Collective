// Returns what is marked in the text, or where the caret is. When somebody uses a button outside of the text, it is what was
// marked before.
//
//     range(editor).collapsed
export default function range(editor) {
  const { page } = editor;
  const chosen = getSelection();
  if (chosen.rangeCount) {
    const now = chosen.getRangeAt(0);
    if (page.contains(now.commonAncestorContainer)) { editor.last = now.cloneRange(); return now.cloneRange(); }
  }
  if (editor.last && page.contains(editor.last.startContainer) && page.contains(editor.last.endContainer)) return editor.last.cloneRange();
  const end = document.createRange();
  let last = page;
  while (last.lastElementChild && last.lastElementChild.localName !== 'br' && last.lastElementChild.isContentEditable) last = last.lastElementChild;
  end.selectNodeContents(last);
  if (last.lastChild?.localName === 'br') end.setEndBefore(last.lastChild);
  end.collapse(false);
  return end;
}
