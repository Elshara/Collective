// A field with rows: one more, one less, up and down. The last row of the server serves as the pattern.
import icon from './icon.js';
import make from './make.js';
import t from './t.js';
import wake from './wake.js';

export default function rows(box) {
  const name = box.dataset.name;
  const most = Number(box.dataset.most) || 500;
  const button = make('button', { type: 'button', class: 'small-button', onclick: () => add() }, icon('plus'), box.dataset.title || t('One more'));
  const all = () => [...box.children].filter(row => row !== button);
  const isEmpty = row => ![...row.querySelectorAll('input, select, textarea')].some(control => (control.matches('[type=checkbox], [type=radio]') ? control.checked && !control.defaultChecked : control.type !== 'hidden' && control.tagName !== 'SELECT' && control.value !== ''));
  if (!all().length) return;
  const pattern = all().at(-1).cloneNode(true);
  let next = all().length;
  const old = next - 1;
  const change = (text, to) => text.replaceAll(`${name}[${old}]`, `${name}[${to}]`).replaceAll(`${name.replace(/\W+/g, '-').replace(/-$/, '')}-${old}-`, `${name.replace(/\W+/g, '-').replace(/-$/, '')}-${to}-`);
  const add = () => {
    const row = pattern.cloneNode(true);
    const to = next++;
    for (const element of [row, ...row.querySelectorAll('*')]) for (const { name: key, value } of [...element.attributes]) if (['name', 'id', 'for', 'aria-describedby', 'data-name'].includes(key)) element.setAttribute(key, change(value, to));
    for (const control of row.querySelectorAll('input:not([type=hidden], [type=checkbox], [type=radio]), textarea')) { control.value = ''; control.removeAttribute('value'); }
    button.before(row);
    wake(row);
    row.querySelector('input:not([type=hidden]), select, textarea')?.focus();
    count();
  };
  const count = () => { button.hidden = all().length >= most; };
  box.append(button);
  // The empty row at the end was for people without scripts
  if (all().length > 1 && isEmpty(all().at(-1))) all().at(-1).remove();
  box.addEventListener('click', event => {
    const control = event.target.closest('[data-moves], [data-drops=row]');
    const row = control && all().find(one => one.contains(control));
    if (!row || control.closest('[data-does~=rows]') !== box) return;
    if (control.dataset.drops) {
      const near = row.nextElementSibling ?? row.previousElementSibling;
      if (all().length === 1) { for (const field of row.querySelectorAll('input:not([type=hidden]), textarea, select')) if (field.matches('[type=checkbox], [type=radio]')) field.checked = false; else if (field.tagName === 'SELECT') field.selectedIndex = 0; else field.value = ''; } else row.remove();
      near?.querySelector('input, select, button')?.focus();
      count();
    } else if (control.dataset.moves === 'up') row.previousElementSibling?.before(row);
    else if (row.nextElementSibling !== button) row.nextElementSibling?.after(row);
    if (control.isConnected) control.focus();
    box.dispatchEvent(new Event('input', { bubbles: true }));
  });
  count();
}
