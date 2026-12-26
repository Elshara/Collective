// Puts a number into the text and a place for the remark at its end. The numbers take care of themselves.
//
//     footnote: <p>a[]b</p>  →  <p>a<sup id="t-ref-1" contenteditable="false"><a href="#t-note-1">1</a></sup>b</p><section class="notes"><ol><li id="t-note-1">[] <a class="note-back" aria-label="Back to the text" href="#t-ref-1" contenteditable="false">↩</a></li></ol></section>
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import make from '../make.js';
import notes from '../Editor/notes.js';
import range from '../Editor/range.js';

export default editor => {
  if (editor.mode !== 'rich') { import('../Editor/write.js').then(({ default: write }) => { const { area } = editor; const n = (area.value.match(/\[\^\d+\](?!:)/g) ?? []).length + 1; const at = area.selectionStart; write(editor, `[^${n}]`); area.value = `${area.value.trimEnd()}\n\n[^${n}]: `; area.dispatchEvent(new Event('input', { bubbles: true })); area.setSelectionRange(area.value.length, area.value.length); area.scrollTop = area.scrollHeight; return at; }); return; }
  change(editor, () => {
    const { page } = editor;
    const now = range(editor);
    now.collapse(false);
    if (now.startContainer.parentElement?.closest('.notes')) return;
    const key = `new-${Date.now()}`;
    now.insertNode(make('sup', { id: `ref-${key}` }, make('a', { href: `#${key}` }, '?')));
    let box = page.querySelector('section.notes');
    if (!box) { box = make('section', { class: 'notes' }, make('ol')); page.append(box); }
    const item = make('li', { id: key }, document.createTextNode('\u200b'));
    box.querySelector('ol').append(item);
    notes(editor);
    choose(editor, item.firstChild, 1);
    item.scrollIntoView({ block: 'nearest' });
  });
};
