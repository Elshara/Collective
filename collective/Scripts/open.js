// Opens a dialog with HTML or elements in it, and returns it. Escape, the button and a click beside it close it. It is for what needs the whole screen,
// such as pictures and the tools of the editor; everything else opens in the menu (see panel.js).
//
//     const dialog = open('<h2>Share</h2>…')    open('<form>…', { before: part => … })
import enter from './enter.js';
import icon from './icon.js';
import make from './make.js';
import t from './t.js';

export default function open(contents, { title = '', look = '', before = null, ended = null } = {}) {
  const inside = make('div', { class: 'dialog-inside' });
  const dialog = make('dialog', { class: look || null }, make('button', { type: 'button', class: 'close round plain', 'aria-label': t('Close') }, icon('close')), inside);
  const isTouched = () => dialog.querySelector('form.is-touched') && !confirm(t('Close it without saving?'));
  const fill = (what, prepare = null) => enter(dialog, inside, what, { title, before: prepare });
  dialog.fill = fill;
  dialog.firstElementChild.addEventListener('click', () => { if (!isTouched()) dialog.close(); });
  dialog.addEventListener('cancel', event => { if (event.target === dialog && isTouched()) event.preventDefault(); });
  dialog.addEventListener('close', event => { if (event.target === dialog) { dialog.remove(); ended?.(); } });
  dialog.addEventListener('click', event => { if (event.target.closest('[data-closes]:not(form)')) { event.preventDefault(); dialog.close(); } });
  dialog.addEventListener('pointerdown', event => {
    const edge = dialog.getBoundingClientRect();
    if (event.target === dialog && (event.clientX < edge.left || event.clientX > edge.right || event.clientY < edge.top || event.clientY > edge.bottom) && !isTouched()) dialog.close();
  });
  dialog.addEventListener('input', event => event.target.form?.classList.add('is-touched'));
  document.body.append(dialog);
  dialog.showModal();
  fill(contents, before);
  return dialog;
}
