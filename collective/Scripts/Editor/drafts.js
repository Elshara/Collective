// Keeps what somebody writes in this browser until it has been sent, and offers it again when the page was closed too early.
//
//     drafts(editor)
import fill from './fill.js';
import make from '../make.js';
import output from './output.js';
import remember from './remember.js';
import save from './save.js';
import show from './show.js';
import t from '../t.js';

const days = 30;

export default function drafts(editor) {
  const { area, box, form, line } = editor;
  if (box.closest('[data-does~=composer]') || !form) return;
  const key = `text ${location.pathname}${location.search} ${area.name}`;
  const read = () => { try { return JSON.parse(localStorage.getItem(key)); } catch { return null; } };
  const forget = () => { try { localStorage.removeItem(key); } catch { /* private window */ } };
  try { for (const one of Object.keys(localStorage)) if (one.startsWith('text ') && Date.now() - (JSON.parse(localStorage.getItem(one))?.when ?? 0) > days * 864e5) localStorage.removeItem(one); } catch { /* private window */ }
  const first = output(editor);
  const kept = read();
  if (kept?.text && kept.text !== first && kept.mode === editor.mode) {
    const time = new Date(kept.when).toLocaleString(document.documentElement.lang || 'en', { dateStyle: 'medium', timeStyle: 'short' });
    const note = make('div', { class: 'editor-found', role: 'status' }, make('span', { class: 'grow' }, t('You were writing here ({time}) and have not sent it.', { time })),
      make('button', { type: 'button', class: 'small-button', onclick: () => { if (editor.mode === 'rich') { remember(editor); fill(editor, kept.text); remember(editor); save(editor, true); show(editor); } else { area.value = kept.text; area.dispatchEvent(new Event('input', { bubbles: true })); } note.remove(); editor.focus(); } }, t('Go on with it')),
      make('button', { type: 'button', class: 'small-button plain', onclick: () => { forget(); note.remove(); } }, t('Forget it')));
    editor.room.before(note);
  }
  let clock;
  form.addEventListener('input', () => {
    clearTimeout(clock);
    clock = setTimeout(() => {
      const text = output(editor);
      if (text === first) return;
      try { localStorage.setItem(key, JSON.stringify({ text, mode: editor.mode, when: Date.now() })); line.say(t('Kept in this browser')); } catch { /* full, or a private window */ }
    }, 1200);
  });
  const end = () => { clearTimeout(clock); forget(); };
  form.addEventListener('done', end);
  form.addEventListener('submit', event => { setTimeout(() => { if (!event.defaultPrevented) end(); }); });
}
