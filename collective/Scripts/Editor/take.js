// Sends files and puts them into the text where the caret is: pictures, sounds and films can be seen at once, everything else as
// a card. One can go on writing while they arrive.
//
//     take(editor, [...input.files])
import change from './change.js';
import dress from './dress.js';
import icon from '../icon.js';
import insert from './insert.js';
import load from '../load.js';
import make from '../make.js';
import save from './save.js';
import show from './show.js';
import t from '../t.js';
import tell from '../tell.js';
import upload from '../upload.js';
import write from './write.js';

let number = 0;

export default async function take(editor, files) {
  const { area, box, form, mode, page } = editor;
  const { largest, part } = box.dataset;
  const uploads = form ? form.uploads ??= new Set() : new Set();
  editor.arrived ??= new Map();
  // Many pictures at once are a gallery
  const isGallery = files.length > 3 && files.every(file => file.type.startsWith('image/')) && editor.tools.gallery;
  const pieces = (isGallery ? [files] : files.map(file => [file])).map(some => {
    const id = `sends-${++number}`;
    const [first] = some;
    const address = /^(image|video)\//.test(first.type) ? URL.createObjectURL(first) : null;
    const name = some.length > 1 ? t('{n} pictures', { n: some.length }) : first.name;
    const html = `<div class="object object-waits editor-only" contenteditable="false" data-sends="${id}">${address && first.type.startsWith('image/') ? `<img src="${address}" alt="">` : ''}<span class="object-look"></span></div>`;
    return { id, some, name, html };
  });
  if (mode === 'rich') change(editor, () => { for (const { html } of pieces) insert(editor, html); });
  const piece = id => page.querySelector(`[data-sends="${id}"]`);
  await Promise.all(pieces.map(async ({ id, some, name }) => {
    const bar = make('progress', { max: 1, value: 0, 'aria-label': t('Sending {name}', { name }) });
    piece(id)?.querySelector('.object-look').append(icon('file'), make('b', {}, name), bar);
    if (mode !== 'rich') editor.line.say(t('Sending {name}', { name }));
    const work = (async () => {
      const known = [];
      for (const [n, file] of some.entries()) known.push(await upload(file, { largest: Number(largest) || Infinity, part: Number(part) || 1048576, progress: value => { const shown = piece(id)?.querySelector('progress') ?? bar; shown.value = (n + value) / some.length; } }));
      const kind = { image: 'picture', audio: 'sound', video: 'video' }[known[0].type.split('/')[0]] ?? 'file';
      const tool = isGallery ? 'gallery' : (editor.tools[kind] ? kind : 'file');
      const body = new FormData();
      body.append('_make', 1);
      body.append('_form', 1);
      if (mode !== 'rich') body.append('as', mode);
      known.forEach((file, n) => { body.append(`${isGallery ? 'files' : 'file'}[${n}][id]`, file.id); });
      const answer = await load(`/part/tool/${tool}`, { body });
      if (!answer.html && !answer.text) throw new Error(Object.values(answer.problems ?? {})[0] ?? t('The server does not accept this file.'));
      return answer;
    })();
    uploads.add(work);
    try {
      const { html, text } = await work;
      if (mode !== 'rich') { write(editor, `${text ?? html}\n`); editor.line.say(''); return; }
      editor.arrived.set(id, html);
      arrive(editor);
      if (some.length === 1 && some[0].type.startsWith('image/')) editor.line.say(t('Choose the picture and describe it for people who cannot see it.'));
    } catch (error) {
      editor.arrived.set(id, '');
      arrive(editor);
      if (mode !== 'rich') { editor.line.say(''); area.focus(); }
      tell(error.message, { bad: true });
    } finally { uploads.delete(work); }
  }));
}

// Puts everything that has arrived in the place of the bars. Undo can bring bars back that are finished long ago
export function arrive(editor) {
  let hasChanged = false;
  for (const waiting of editor.page.querySelectorAll('[data-sends]')) {
    const html = editor.arrived?.get(waiting.dataset.sends);
    if (html === undefined) continue;
    const template = document.createElement('template');
    template.innerHTML = html;
    dress(editor, template.content);
    waiting.replaceWith(template.content);
    hasChanged = true;
  }
  if (!hasChanged) return;
  // The bar and the picture are the same step for people who undo
  const { page, past } = editor;
  if (past.states[past.at]) past.states[past.at].html = [...page.childNodes].map(node => node.outerHTML ?? node.data);
  save(editor);
  show(editor);
}
