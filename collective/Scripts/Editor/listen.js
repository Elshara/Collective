// Follows what happens in the page: the caret, clicks on pictures, ticks in lists.
//
//     listen(editor)
import change from './change.js';
import choose from './choose.js';
import make from '../make.js';
import range from './range.js';
import remember from './remember.js';
import save from './save.js';
import show from './show.js';
import size from './size.js';

const pieces = 'img, video, audio, hr, [data-keeps]';

export default function listen(editor) {
  const { page, room } = editor;
  const pick = element => {
    editor.chosen?.classList.remove('is-chosen');
    if (editor.chosen?.className === '') editor.chosen.removeAttribute('class');
    editor.chosen = element;
    element?.classList.add('is-chosen');
    size(editor, element);
  };
  document.addEventListener('selectionchange', () => {
    if (!editor.box.isConnected || editor.mode !== 'rich') return;
    const chosen = getSelection();
    if (!chosen.rangeCount || !page.contains(chosen.anchorNode)) return;
    const now = range(editor);
    const { startContainer: node, startOffset: at } = now;
    // One piece alone is marked: it gets a frame and its own tools
    const only = node.nodeType === 1 && now.endContainer === node && now.endOffset === at + 1 && node.childNodes[at].nodeType === 1 && node.childNodes[at].matches(pieces) ? node.childNodes[at] : null;
    if (only !== editor.chosen) pick(only);
    show(editor);
  });
  page.addEventListener('click', event => {
    const piece = event.target.closest('[data-sends]') ? null : event.target.closest(pieces);
    if (event.target.matches('input[type=checkbox]')) { const box = event.target; setTimeout(() => change(editor, () => box.toggleAttribute('checked', box.checked))); return; }
    if (event.target.closest('summary')) event.preventDefault();
    if (piece && page.contains(piece)) {
      const now = document.createRange();
      now.selectNode(piece);
      choose(editor, now);
      return;
    }
    const link = event.target.closest('a[href]');
    if (link && (event.ctrlKey || event.metaKey)) window.open(link.href, '_blank', 'noopener');
  });
  // Below the last piece there is always room for another line
  page.addEventListener('pointerdown', event => {
    if (event.target !== page || !page.lastElementChild) return;
    const last = page.lastElementChild;
    if (event.clientY <= last.getBoundingClientRect().bottom || (last.localName === 'p' && last.isContentEditable)) return;
    event.preventDefault();
    change(editor, () => { const line = make('p', {}, make('br')); last.after(line); choose(editor, line, 0); });
  });
  page.addEventListener('input', event => {
    const { inputType } = event;
    if (editor.isComposing) return;
    clearTimeout(editor.typing);
    const isTyped = /^(insertText|insertCompositionText|deleteContent)/.test(inputType ?? '');
    editor.typing = setTimeout(() => { editor.typing = 0; import('./tidy.js').then(({ default: tidy }) => { tidy(editor); remember(editor, isTyped ? 'type' : ''); show(editor); }); }, page.childElementCount ? 300 : 0);
    save(editor);
    show(editor);
  });
  page.addEventListener('blur', () => { save(editor); });
  // When the text gets the focus back, a browser puts the caret at its beginning; here it goes where it was
  page.addEventListener('focus', () => {
    const { last } = editor;
    if (!last || !page.contains(last.startContainer) || !page.contains(last.endContainer)) return;
    const chosen = getSelection();
    chosen.removeAllRanges();
    chosen.addRange(last.cloneRange());
  });
  room.addEventListener('scroll', () => size(editor, editor.chosen), { passive: true, capture: true });
}
