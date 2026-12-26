// Writes at each field of a form what is wrong with it, and goes to the first one.
//
//     mark(form, { title: 'This is needed.' })
import make from './make.js';

export default function mark(form, problems) {
  for (const row of form.querySelectorAll('.has-problem')) { row.classList.remove('has-problem'); row.querySelector(':scope > .problem')?.remove(); }
  for (const control of form.querySelectorAll('[aria-invalid]')) {
    control.removeAttribute('aria-invalid');
    control.setAttribute('aria-describedby', (control.getAttribute('aria-describedby') ?? '').split(' ').filter(id => !id.endsWith('-problem')).join(' '));
  }
  let first = null;
  for (const [name, text] of Object.entries(problems)) {
    const control = [...form.elements].find(one => one.name === name || one.name?.startsWith(`${name}[`) || one.name === `upload_${name}[]`);
    const row = control?.closest('.field');
    if (!row) continue;
    const id = `${control.id || name.replace(/\W+/g, '-')}-problem`;
    row.classList.add('has-problem');
    row.append(make('p', { class: 'problem', id }, text));
    control.setAttribute('aria-invalid', 'true');
    control.setAttribute('aria-describedby', `${control.getAttribute('aria-describedby') ?? ''} ${id}`.trim());
    for (let more = row.closest('details'); more; more = more.parentElement.closest('details')) more.open = true;
    first ??= row.querySelector('[contenteditable]') ?? control;
  }
  first?.focus();
}
