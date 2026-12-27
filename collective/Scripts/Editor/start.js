// Builds an editor around a text box: the tools, the page to write on and the line below it.
//
//     const editor = await start(box, area)
import choose from './choose.js';
import dress from './dress.js';
import drafts from './drafts.js';
import fill from './fill.js';
import grip from './grip.js';
import keys from './keys.js';
import listen from './listen.js';
import load from '../load.js';
import make from '../make.js';
import names from './names.js';
import paste from './paste.js';
import range from './range.js';
import remember from './remember.js';
import save from './save.js';
import show from './show.js';
import status from './status.js';
import t from '../t.js';
import toolbar from './toolbar.js';
import turn from './turn.js';

let number = 0;
let known = null;
const look = new URL('../../Look/editor.css', import.meta.url).pathname;

export default async function start(box, area) {
  if (!document.querySelector(`link[href="${look}"]`)) {
    const link = make('link', { rel: 'stylesheet', href: look });
    const isThere = new Promise(resolve => { link.onload = link.onerror = resolve; });
    document.head.append(link);
    await isThere;
  }
  known ??= load('/part/tools', { isQuiet: true });
  const { groups, tools } = await known;
  const id = `editor-${++number}`;
  const label = area.id ? box.closest('form, dialog, body').querySelector(`label[for="${CSS.escape(area.id)}"]`) : null;
  if (label) label.id ||= `${id}-label`;
  const format = box.querySelector('.editor-format select');
  const page = make('div', { class: 'editor-page prose', id, contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-labelledby': label?.id ?? null, 'aria-label': label ? null : area.getAttribute('aria-label') ?? t('Text'), 'aria-describedby': area.getAttribute('aria-describedby'), spellcheck: 'true', 'data-hint': area.placeholder || null });
  const editor = {
    id, box, area, page, format, groups, tools, form: box.closest('form'), size: box.dataset.size, takesFiles: box.dataset.files === 'yes', most: area.maxLength > 0 ? area.maxLength : 0,
    mode: 'rich', last: null, chosen: null, past: { states: [], at: -1, kind: '', time: 0 },
    focus() { if (editor.mode === 'rich') { page.focus(); if (!page.contains(getSelection().anchorNode)) { const now = range(editor); choose(editor, now); } } else area.focus(); },
  };
  box.editor = editor;
  editor.room = make('div', { class: 'editor-room' }, page);
  editor.bar = toolbar(editor);
  editor.line = status(editor);
  box.querySelector('.editor-format').hidden = true;
  box.prepend(editor.bar);
  area.before(editor.room);
  box.append(editor.line);
  area.hidden = true;
  if (label) label.addEventListener('click', event => { event.preventDefault(); editor.focus(); });
  try { document.execCommand('defaultParagraphSeparator', false, 'p'); document.execCommand('styleWithCSS', false, 'false'); } catch { /* only some browsers know this */ }
  // A text in Markdown or BBCode stays in the way it was written until somebody wants to see it
  const wanted = format.value === 'auto' || format.value === 'plain' ? 'html' : format.value;
  if (wanted === 'html') { fill(editor, area.value); remember(editor); } else await turn(editor, wanted, true);
  listen(editor);
  keys(editor);
  paste(editor);
  names(editor);
  if (editor.size !== 'small') { drafts(editor); if (matchMedia('(hover: hover)').matches) grip(editor); }
  area.addEventListener('written', () => { if (editor.mode === 'rich') { fill(editor, area.value); editor.past.states = []; editor.past.at = -1; remember(editor); } show(editor); });
  editor.form?.addEventListener('formdata', event => { save(editor, true); if (area.name && event.formData.has(area.name)) event.formData.set(area.name, area.value); });
  editor.form?.addEventListener('reset', () => setTimeout(() => area.dispatchEvent(new Event('written'))));
  box.classList.remove('is-asleep');
  box.classList.add('is-ready');
  show(editor);
  box.dispatchEvent(new CustomEvent('ready', { bubbles: true }));
  return editor;
}
