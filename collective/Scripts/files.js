// A field for files: choose, drop or paste them; see them at once; they are sent while the rest is written.
import icon from './icon.js';
import make from './make.js';
import t from './t.js';
import tell from './tell.js';
import upload from './upload.js';

export default function files(box) {
  const { name, most, largest, part } = box.dataset;
  const form = box.closest('form');
  const list = box.querySelector('.files-chosen');
  const picker = box.querySelector('input[type=file]');
  const isMany = Number(most) !== 1;
  const accepts = (picker.accept || '').split(',').filter(Boolean);
  const uploads = form.uploads ??= new Set();
  let next = 1000;
  const fits = file => !accepts.length || accepts.some(type => (type.endsWith('/*') ? file.type.startsWith(type.slice(0, -1)) : file.type === type || file.name.toLowerCase().endsWith(type)));
  const dress = item => {
    // The tick box "Remove" is for people without scripts
    item.querySelector('.tick')?.remove();
    item.append(make('div', { class: 'files-tools' }, isMany ? [make('button', { type: 'button', class: 'round plain small-button', 'aria-label': t('Move up'), onclick: () => { item.previousElementSibling?.before(item); } }, icon('chevron-up')),
      make('button', { type: 'button', class: 'round plain small-button', 'aria-label': t('Move down'), onclick: () => { item.nextElementSibling?.after(item); } }, icon('chevron-down'))] : null,
    make('button', { type: 'button', class: 'round plain small-button', 'aria-label': t('Remove'), onclick: () => { item.isGone = true; item.remove(); picker.focus(); box.dispatchEvent(new Event('input', { bubbles: true })); } }, icon('close'))));
  };
  const add = chosen => {
    for (const file of chosen) {
      if (!fits(file)) { tell(t('“{name}” is not a file of the right type.', { name: file.name }), { bad: true }); continue; }
      if (!isMany) { for (const old of [...list.children]) { old.isGone = true; old.remove(); } } else if (list.children.length >= Number(most)) { tell(t('{n} files are enough.', { n: most }), { bad: true }); break; }
      const n = next++;
      const address = /^(image|video)\//.test(file.type) ? URL.createObjectURL(file) : null;
      const bar = make('progress', { max: 1, value: 0, 'aria-label': t('Sending {name}', { name: file.name }) });
      const item = make('li', { class: 'files-item' }, address ? (file.type.startsWith('video/') ? make('video', { src: address, class: 'thumbnail', muted: true, preload: 'metadata' }) : make('img', { src: address, alt: '', class: 'thumbnail' })) : make('span', { class: 'thumbnail' }, icon(file.type.startsWith('audio/') ? 'music' : 'file')),
        make('span', { class: 'files-name' }, file.name), bar);
      dress(item);
      list.append(item);
      const work = upload(file, { largest: Number(largest), part: Number(part), progress: value => { bar.value = value; }, isWanted: () => !item.isGone }).then(known => {
        if (item.isGone) return;
        bar.replaceWith(make('input', { type: 'hidden', name: `${name}[${n}][id]`, value: known.id }), /^(image|video)\//.test(known.type) && !box.dataset.plain ? make('label', {}, make('span', {}, t('Description for people who cannot see it')), make('input', { type: 'text', name: `${name}[${n}][alt]`, maxlength: 1500 })) : '');
        if (known.small) item.querySelector('.thumbnail')?.replaceWith(make('img', { src: known.small, alt: '', class: 'thumbnail' }));
        box.dispatchEvent(new Event('input', { bubbles: true }));
      }).catch(error => { if (item.isGone) return; item.classList.add('has-problem'); bar.replaceWith(make('p', { class: 'problem', role: 'alert' }, error.message)); }).finally(() => uploads.delete(work));
      uploads.add(work);
    }
    picker.value = '';
  };
  picker.addEventListener('change', () => add([...picker.files]));
  [...list.children].forEach(dress);
  box.takeFiles = add;
  // Files can be dropped anywhere on the form; the first field for files that takes them gets them
  if (form.takesDrops) { form.addEventListener('reset', () => list.replaceChildren()); return; }
  form.takesDrops = true;
  const give = given => { const target = [...form.querySelectorAll('.files-input')].find(one => one.takeFiles && one.offsetParent) ?? box; target.takeFiles([...given]); };
  form.addEventListener('dragover', event => { if ([...event.dataTransfer.types].includes('Files')) { event.preventDefault(); form.classList.add('takes-files'); } });
  form.addEventListener('dragleave', event => { if (!form.contains(event.relatedTarget)) form.classList.remove('takes-files'); });
  form.addEventListener('drop', event => { form.classList.remove('takes-files'); if (event.defaultPrevented || !event.dataTransfer.files.length) return; event.preventDefault(); give(event.dataTransfer.files); });
  form.addEventListener('paste', event => { if (event.defaultPrevented || !event.clipboardData.files.length || event.clipboardData.types.includes('text/html')) return; event.preventDefault(); give(event.clipboardData.files); });
  form.addEventListener('reset', () => list.replaceChildren());
}
