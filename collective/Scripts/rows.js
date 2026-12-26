// A field with rows: one more, one less, up and down. The empty row of the server serves as the pattern.
import icon from './icon.js';
import make from './make.js';
import t from './t.js';
import wake from './wake.js';

export default function rows(box) {
  const name = box.dataset.name;
  const most = Number(box.dataset.most) || 500;
  const button = make('button', { type: 'button', class: 'small-button', onclick: () => add() }, icon('plus'), box.dataset.title || t('One more'));
  const all = () => [...box.children].filter(row => row !== button);
  if (!all().length) return;
  const pattern = (all().find(row => 'new' in row.dataset) ?? all().at(-1)).cloneNode(true);
  let next = all().length;
  const old = [...pattern.querySelectorAll('[name]')].find(one => one.name.startsWith(`${name}[`))?.name.slice(name.length).match(/^\[(\d+)\]/)?.[1] ?? next - 1;
  // Some rows always come last, unless somebody has moved them
  const place = () => { let at = button; for (const row of all().reverse()) { if (!('tail' in row.dataset)) break; at = row; } return at; };
  const id = name.replace(/\W+/g, '-').replace(/-$/, '');
  const change = (text, to) => text.replaceAll(`${name}[${old}]`, `${name}[${to}]`).replaceAll(`${id}-${old}-`, `${id}-${to}-`);
  const add = () => {
    const row = pattern.cloneNode(true);
    const to = next++;
    for (const element of [row, ...row.querySelectorAll('*')]) for (const { name: key, value } of [...element.attributes]) if (['name', 'id', 'for', 'list', 'aria-describedby', 'aria-labelledby', 'data-name', 'data-when'].includes(key)) element.setAttribute(key, change(value, to));
    if (!('new' in row.dataset)) for (const control of row.querySelectorAll('input:not([type=hidden], [type=checkbox], [type=radio]), textarea')) { control.value = ''; control.removeAttribute('value'); }
    // The pattern may come from a part that was not needed at that time
    for (const one of row.querySelectorAll('[data-when]')) one.hidden = false;
    for (const control of row.querySelectorAll('[data-off]')) { control.disabled = false; delete control.dataset.off; }
    place().before(row);
    wake(row);
    row.querySelector('input:not([type=hidden]), select, textarea')?.focus();
    changed();
  };
  // The first answers of a row stand above it when it is closed
  const says = row => {
    const parts = [...row.querySelectorAll(':scope > details > summary > [data-says]')];
    for (const part of parts) {
      const control = [...row.querySelectorAll('[name]')].find(one => one.name.startsWith(`${name}[`) && one.name.slice(name.length).match(/^\[\d+\]\[(\w+)\]$/)?.[1] === part.dataset.says);
      if (control) part.textContent = control.tagName === 'SELECT' ? (control.value === '' ? '' : control.selectedOptions[0].textContent) : control.value.replace(/\s+/g, ' ').trim().slice(0, 60);
    }
    const other = row.querySelector(':scope > details > summary > [data-else]');
    if (other) { other.hidden = Boolean(parts[0]?.textContent); if (!other.hidden) for (const part of parts) part.textContent = ''; }
  };
  const count = () => {
    button.hidden = all().length >= most;
    for (const [n, row] of all().entries()) for (const one of [row, ...row.querySelectorAll(':scope > .row-tools > button')]) if (one.hasAttribute('aria-label')) one.setAttribute('aria-label', one.getAttribute('aria-label').replace(/\d+/, n + 1));
  };
  const changed = () => { count(); box.dispatchEvent(new Event('input', { bubbles: true })); };
  box.append(button);
  // Empty rows at the end were for people without scripts
  const unused = all().filter(row => 'new' in row.dataset);
  for (const row of unused.slice(unused.length === all().length ? 1 : 0)) row.remove();
  box.addEventListener('input', event => { const row = all().find(one => one.contains(event.target)); if (row) says(row); });
  box.addEventListener('click', event => {
    const control = event.target.closest('[data-moves], [data-drops=row]');
    const row = control && all().find(one => one.contains(control));
    if (!row || control.closest('[data-does~=rows]') !== box) return;
    if (control.dataset.drops) {
      const near = row.nextElementSibling ?? row.previousElementSibling;
      if (all().length === 1) { for (const field of row.querySelectorAll('input:not([type=hidden]), textarea, select')) if (field.matches('[type=checkbox], [type=radio]')) field.checked = false; else if (field.tagName === 'SELECT') field.selectedIndex = 0; else field.value = ''; says(row); } else row.remove();
      near?.querySelector('input:not([type=hidden]), select, summary, button')?.focus();
    } else if (control.dataset.moves === 'up') row.previousElementSibling?.before(row);
    else if (row.nextElementSibling !== button) row.nextElementSibling?.after(row);
    if (control.isConnected) control.focus();
    changed();
  });
  count();
}
