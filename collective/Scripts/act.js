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
    // A box is ticked at once, and only if something goes wrong it changes back
    const turn = button?.getAttribute('role') === 'checkbox' ? () => button.setAttribute('aria-checked', button.getAttribute('aria-checked') !== 'true') : () => {};
    turn();
    let answer = null;
    try {
      if (form.uploads?.size) { tell(t('Sent as soon as the files have arrived.')); await Promise.allSettled([...form.uploads]); }
      const body = new FormData(form);
      if (event.submitter?.name) body.set(event.submitter.name, event.submitter.value);
      answer = await load(form.getAttribute('action'), { body: pack(body) });
    } catch { /* load() has said what is wrong */ }
    form.removeAttribute('aria-busy');
    button?.removeAttribute('aria-busy');
    if (!answer) { turn(); return; }
    // A visitor has begun something: the next page asks for the name
    if (answer.begins) { form.classList.remove('is-touched'); HTMLFormElement.prototype.submit.call(form); return; }
    mark(form, answer.problems ?? (answer.field ? { [answer.field]: answer.error } : {}));
    // With many ideas, some can have worked and others not
    if (answer.error || !answer.ok && !answer.done?.length) { turn(); tell(answer.error ?? answer.message, { bad: true }); return; }
    form.classList.remove('is-touched');
    form.dispatchEvent(new CustomEvent('done', { detail: answer, bubbles: true }));
    // A line for the next one stays where it is, ready for one more; only its list is renewed
    if (form.dataset.renews) {
      form.reset();
      form.querySelector('.field :is(input:not([type=hidden]), textarea)')?.focus();
      tell(answer.message, { undo: answer.undo });
      refresh(location.href, `[data-list="${form.dataset.renews}"]`);
      return;
    }
    // What has been made appears where the form says; everything else has a page of its own
    if (answer.moves && !(answer.shown && form.dataset.puts && document.querySelector(form.dataset.puts))) { location.href = answer.go; return; }
    form.closest('.menu-list[popover]')?.hidePopover();
    form.closest('dialog')?.close();
    form.closest('.toast')?.remove();
    const hasChanged = put(answer, form);
    if (answer.shown && form.dataset.puts && form.isConnected) form.reset();
    tell(answer.message, { bad: !answer.ok, undo: answer.undo, ways: answer.made && form.dataset.puts ? [] : answer.ways });
    if (!hasChanged || answer.renews) refresh();
  });
}
