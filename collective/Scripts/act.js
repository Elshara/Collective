// Sends a form without leaving the page, and shows what has changed: new numbers, new posts, what is gone.
import load from './load.js';
import mark from './mark.js';
import pack from './pack.js';
import put from './put.js';
import refresh from './refresh.js';
import t from './t.js';
import tell from './tell.js';

export default function act(form) {
  form.addEventListener('input', () => form.classList.add('is-touched'));
  form.addEventListener('submit', async event => {
    if (event.defaultPrevented || event.submitter?.formMethod === 'dialog') return;
    event.preventDefault();
    if (form.getAttribute('aria-busy')) return;
    const button = event.submitter ?? form.querySelector('button:not([type=button])');
    form.setAttribute('aria-busy', 'true');
    button?.setAttribute('aria-busy', 'true');
    let answer = null;
    try {
      if (form.uploads?.size) { tell(t('Sent as soon as the files have arrived.')); await Promise.allSettled([...form.uploads]); }
      const body = new FormData(form);
      if (event.submitter?.name) body.set(event.submitter.name, event.submitter.value);
      answer = await load(form.getAttribute('action'), { body: pack(body) });
    } catch { /* load() has said what is wrong */ }
    form.removeAttribute('aria-busy');
    button?.removeAttribute('aria-busy');
    if (!answer) return;
    // A visitor has begun something: the next page asks for the name
    if (answer.begins) { form.classList.remove('is-touched'); HTMLFormElement.prototype.submit.call(form); return; }
    mark(form, answer.problems ?? (answer.field ? { [answer.field]: answer.error } : {}));
    // With many ideas, some can have worked and others not
    if (answer.error || !answer.ok && !answer.done?.length) { tell(answer.error ?? answer.message, { bad: true }); return; }
    form.classList.remove('is-touched');
    // What has been made appears where the form says; everything else has a page of its own
    if (answer.moves && !(answer.shown && form.dataset.puts && document.querySelector(form.dataset.puts))) { location.href = answer.go; return; }
    const dialog = form.closest('dialog');
    form.closest('.menu-list[popover]')?.hidePopover();
    if (dialog) dialog.close();
    form.dispatchEvent(new CustomEvent('done', { detail: answer, bubbles: true }));
    const hasChanged = put(answer, form);
    if (answer.shown && form.dataset.puts && form.isConnected) form.reset();
    tell(answer.message, { bad: !answer.ok, undo: answer.undo, address: answer.made && !form.dataset.puts ? answer.address : '' });
    if (!hasChanged) refresh();
  });
}
