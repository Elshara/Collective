// Turns a field for text into a field with chips: each one can be removed, new ones are found while typing.
//
//     chips(input, { from: words => load(…), known: [{ id: 'ada', title: 'Ada' }], write: list => list.map(one => one.id).join(', '), isFree: true })
import icon from './icon.js';
import make from './make.js';
import suggest from './suggest.js';
import t from './t.js';

export default function chips(input, { from, known, write, isMany = true, isFree = false }) {
  const chosen = [...known];
  const words = make('input', { type: 'text', id: input.id, 'aria-describedby': input.getAttribute('aria-describedby'), placeholder: input.placeholder || null, maxlength: 100, enterkeyhint: 'done' });
  const list = make('ul', { class: 'chosen', 'aria-label': t('Chosen') });
  const box = make('div', { class: 'chips-field', onclick: event => { if (event.target === box) words.focus(); } }, list, words);
  const show = () => {
    list.replaceChildren(...chosen.map(one => make('li', { class: 'chip' }, one.picture ? make('img', { src: one.picture, alt: '' }) : null, make('span', {}, one.title),
      make('button', { type: 'button', 'aria-label': t('Remove {title}', { title: one.title }), onclick: () => { chosen.splice(chosen.indexOf(one), 1); show(); words.focus(); } }, icon('close')))));
    list.hidden = !chosen.length;
    words.hidden = !isMany && chosen.length > 0;
    const value = write(chosen);
    if (input.value !== value) { input.value = value; input.dispatchEvent(new Event('input', { bubbles: true })); input.dispatchEvent(new Event('change', { bubbles: true })); }
  };
  const add = one => {
    if (!isMany) chosen.length = 0;
    if (!chosen.some(other => String(other.id).toLowerCase() === String(one.id).toLowerCase())) chosen.push(one);
    words.value = '';
    show();
    // Where only one can be chosen, the field is gone now: the keyboard stays at what has been chosen
    if (isMany) words.focus(); else list.querySelector('button')?.focus();
  };
  const take = () => { if (isFree) for (const text of words.value.split(/[,;\n]/)) { const title = text.trim().replace(/^#/, ''); if (title) add({ id: title, title }); } };
  suggest(words, { from: async text => (await from(text)).filter(one => !chosen.some(other => other.id === one.id)), pick: add, isFirstChosen: !isFree });
  words.addEventListener('keydown', event => {
    if (event.key === 'Backspace' && !words.value && chosen.length) { chosen.pop(); show(); }
    if ((event.key === 'Enter' || event.key === ',') && words.value.trim() && isFree) { event.preventDefault(); take(); }
  });
  words.addEventListener('blur', () => setTimeout(take, 160));
  words.addEventListener('paste', () => setTimeout(() => { if (/[,;\n]/.test(words.value)) take(); }));
  // Whoever goes on without "Enter" means what stands there: a new tag, or a name that the server looks up
  input.form?.addEventListener('submit', () => { if (isFree) take(); else if (words.value.trim()) input.value = [input.value, words.value.trim()].filter(Boolean).join(', '); }, true);
  input.form?.addEventListener('reset', () => { chosen.splice(0, chosen.length, ...known); show(); });
  // Somebody may be in the field already, because the question has just come
  const isInside = document.activeElement === input;
  input.type = 'hidden';
  input.removeAttribute('id');
  input.after(box);
  show();
  if (!isInside) return;
  // What has been answered already is not taken away by the first key: then the question itself is read
  const title = words.hidden ? input.closest('.wizard')?.querySelector('.ask-title') : null;
  if (title) title.tabIndex = -1;
  (title ?? words).focus({ preventScroll: true });
}
