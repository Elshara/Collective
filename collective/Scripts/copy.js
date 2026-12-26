// Copies a text to the clipboard.
import t from './t.js';
import tell from './tell.js';

export default function copy(button) {
  button.addEventListener('click', async event => {
    event.preventDefault();
    button.closest('[popover]')?.hidePopover();
    try { await navigator.clipboard.writeText(button.dataset.text); tell(t('Copied')); } catch { prompt(t('Copy this:'), button.dataset.text); }
  });
}
