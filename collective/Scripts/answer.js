// "Answer" below a comment: opens a field right there.
import load from './load.js';
import make from './make.js';
import wake from './wake.js';

export default function answer(link) {
  link.addEventListener('click', async event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    const row = link.closest('li') ?? link.closest('article').parentElement;
    const old = row.querySelector(':scope > form');
    if (old) { old.querySelector('textarea, [contenteditable]')?.focus(); return; }
    let form;
    try { form = new DOMParser().parseFromString(await load(`${link.href}&part=1`, { as: 'text' }), 'text/html').querySelector('form'); } catch { location.href = link.href; return; }
    if (!form) { location.href = link.href; return; }
    form = document.adoptNode(form);
    let below = row.querySelector(':scope > ol');
    if (!below) row.append(below = make('ol', { class: 'talk' }));
    below.id ||= `below-${new URL(link.href).searchParams.get('about')}`;
    form.dataset.puts = `#${below.id}`;
    form.className = 'answer-form';
    form.querySelector('[data-closes]')?.addEventListener('click', click => { click.preventDefault(); form.remove(); link.focus(); });
    form.addEventListener('done', () => setTimeout(() => form.remove()));
    below.before(form);
    wake(row);
    setTimeout(() => form.querySelector('[contenteditable], textarea')?.focus(), 80);
  });
}
