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
      // What is new appears here if there is a place for it; everything else has a page of its own
      if (form.dataset.renews || form.dataset.puts && document.querySelector(form.dataset.puts)) body.append('_shows', '1');
      answer = await load(form.getAttribute('action'), { body: pack(body) });
    } catch { /* load() has said what is wrong */ }
    form.removeAttribute('aria-busy');
    button?.removeAttribute('aria-busy');
    if (!answer) { turn(); return; }
    // One question of several: the next one takes its place
    if (answer.next !== undefined) {
      form.classList.remove('is-touched');
      if (form.closest('.wizard')) form.dispatchEvent(new CustomEvent('walk', { detail: answer, bubbles: true }));
      else (await import('./panel.js')).default(answer.next, { from: form });
      return;
    }
    mark(form, answer.problems ?? (answer.field ? { [answer.field]: answer.error } : {}));
    // With many ideas, some can have worked and others not
    if (answer.error || !answer.ok && !answer.done?.length) { turn(); tell(answer.error ?? answer.message, { bad: true }); return; }
    form.classList.remove('is-touched');
    form.dispatchEvent(new CustomEvent('done', { detail: answer, bubbles: true }));
    // It goes on with questions: they come in the same place. As long as nothing has been made, "Back" leads to what has been written here
    if (answer.opens) {
      const isAbove = !!form.closest('dialog');
      tell(answer.message, { ways: answer.ways, of: 'walk' });
      await (await import('./show.js')).default(answer.opens, { from: form, isDeeper: !answer.made && isAbove });
      if (isAbove && (answer.made || answer.renews || answer.done?.length)) refresh(); // the page below shows at once what has been made
      return;
    }
    if (answer.moves) {
      const [page, part] = new URL(answer.go, location.href).href.split('#');
      location.href = answer.go;
      if (part && page === location.href.split('#')[0]) location.reload(); // another part of the same page
      return;
    }
    // A line for the next one stays where it is, ready for one more; only its list is renewed
    if (form.dataset.renews) {
      form.reset();
      form.querySelector('.field :is(input:not([type=hidden]), textarea)')?.focus();
      tell(answer.message, { ways: answer.ways });
      refresh(location.href, `[data-list="${form.dataset.renews}"]`);
      return;
    }
    // At the end of its questions, what has been made counts, not that the last answer has been kept
    const of = form.closest('.wizard') ? 'walk' : null;
    form.closest('.menu-list[popover]')?.hidePopover();
    const box = form.closest('dialog');
    if (box?.finish) box.finish(); else box?.close(true);
    form.closest('.toast, .message')?.dispatchEvent(new Event('end'));
    const hasChanged = put(answer, form);
    if (answer.shown && form.dataset.puts && form.isConnected) form.reset();
    tell(answer.message, { bad: !answer.ok, ways: answer.ways, of });
    if (!hasChanged || answer.renews) refresh();
  });
}
