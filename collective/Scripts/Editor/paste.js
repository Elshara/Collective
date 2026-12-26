// Takes what is pasted or dropped into the text: files, formatted text, addresses, tables.
//
//     paste(editor)
import choose from './choose.js';
import copyOut from './copyOut.js';
import receive from './receive.js';
import remember from './remember.js';
import take from './take.js';

export default function paste(editor) {
  const { area, box, page } = editor;
  const isPicture = html => /^\s*(?:<meta[^>]*>|<!--.*?-->|<\/?(?:html|body|span|div)[^>]*>|\s)*<img[^>]*>(?:<!--.*?-->|<\/?(?:html|body|span|div)[^>]*>|\s)*$/is.test(html);
  page.addEventListener('paste', event => {
    event.preventDefault();
    const { files } = event.clipboardData;
    const html = event.clipboardData.getData('text/html');
    const text = event.clipboardData.getData('text/plain');
    // Office programs send a picture of the text along with it; the text is what people want
    if (files.length && editor.takesFiles && (!html || isPicture(html))) { take(editor, [...files]); return; }
    receive(editor, { html, text, way: editor.nextPaste });
    editor.nextPaste = null;
  });
  area.addEventListener('paste', event => {
    if (!event.clipboardData.files.length || event.clipboardData.types.includes('text/plain') || !editor.takesFiles) return;
    event.preventDefault();
    take(editor, [...event.clipboardData.files]);
  });
  for (const kind of ['copy', 'cut']) page.addEventListener(kind, event => { if (copyOut(editor, event.clipboardData, kind === 'cut')) event.preventDefault(); });
  // Dropping: the caret goes to where the mouse points
  let isMine = false;
  page.addEventListener('dragstart', event => { isMine = true; copyOut(editor, event.dataTransfer, false); });
  page.addEventListener('dragend', () => { isMine = false; });
  const point = event => {
    let place = null;
    if (document.caretPositionFromPoint) { const at = document.caretPositionFromPoint(event.clientX, event.clientY); if (at) { place = document.createRange(); place.setStart(at.offsetNode, at.offset); } } else place = document.caretRangeFromPoint?.(event.clientX, event.clientY);
    if (place && page.contains(place.startContainer) && !place.startContainer.parentElement?.closest('[data-keeps]')) { place.collapse(true); return place; }
    return null;
  };
  box.addEventListener('dragover', event => { if (!event.dataTransfer.types.length || event.target.closest('.editor-bar')) return; event.preventDefault(); event.stopPropagation(); box.classList.add('takes-files'); });
  box.addEventListener('dragleave', event => { if (!box.contains(event.relatedTarget)) box.classList.remove('takes-files'); });
  box.addEventListener('drop', event => {
    box.classList.remove('takes-files');
    const files = [...event.dataTransfer.files];
    if (editor.mode !== 'rich') { if (files.length && editor.takesFiles) { event.preventDefault(); event.stopPropagation(); take(editor, files); } return; }
    event.preventDefault();
    event.stopPropagation();
    const place = point(event);
    if (files.length) { if (place) choose(editor, place); if (editor.takesFiles) take(editor, files); return; }
    const [html, text] = [event.dataTransfer.getData('text/html'), event.dataTransfer.getData('text/plain')];
    if (!place || (!html && !text)) return;
    if (isMine && !event.ctrlKey && !event.altKey) {
      // Moving a part of the text: it leaves its old place first
      const old = getSelection().getRangeAt(0).cloneRange();
      if (old.isPointInRange(place.startContainer, place.startOffset)) return;
      remember(editor);
      old.deleteContents();
    }
    isMine = false;
    choose(editor, place);
    receive(editor, { html, text });
  });
}
