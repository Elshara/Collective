// One question after the other: what comes next takes the place of what has been answered, on a page, in a dialog and in the
// conversation. "Previous", and every value that can be changed, lead to their question in the same way.
import load from './load.js';
import make from './make.js';
import refresh from './refresh.js';
import tell from './tell.js';
import wake from './wake.js';

let isListening = false;

export default function walk(wizard) {
  const dialog = wizard.closest('dialog');
  const show = (html, address) => {
    const next = make('div', {});
    next.innerHTML = html;
    const part = next.querySelector('.wizard');
    if (!part) return false;
    part.className = wizard.className;
    wizard.replaceWith(part);
    wake(part);
    // The first thing that can be answered; where buttons are the answers, the question itself is read first
    const heading = part.querySelector('.ask-title');
    const first = part.querySelector('[autofocus], .field :is(input:not([type=hidden], [hidden]), textarea, select)') ?? heading ?? part.querySelector('a, button');
    if (first === heading && heading) heading.tabIndex = -1;
    first?.focus({ preventScroll: true });
    if (part.getBoundingClientRect().top < 0) part.scrollIntoView({ block: 'nearest' });
    // The button of the browser goes back to the question before
    if (!dialog && address && !part.closest('.talk-log')) {
      history.pushState(null, '', address);
      if (!isListening) { isListening = true; addEventListener('popstate', () => location.reload()); }
    }
    return true;
  };
  wizard.addEventListener('walk', event => {
    const { next, address, message, ways, renews } = event.detail;
    if (!show(next, address)) return;
    if (message) tell(message, { ways, of: 'walk' });
    // What lies behind the dialog is shown as it is now as soon as the dialog is closed
    if (dialog && message) dialog.addEventListener('close', () => (renews ? location.reload() : refresh()), { once: true });
    else if (renews && message) refresh();
  });
  wizard.addEventListener('click', async event => {
    const link = event.target.closest('a[data-walks]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    if (link.dataset.walks === 'back') { if (dialog) { event.preventDefault(); dialog.close(); } return; }
    event.preventDefault();
    if (link.getAttribute('aria-busy')) return;
    link.setAttribute('aria-busy', 'true');
    const address = new URL(link.href);
    address.searchParams.set('part', '1');
    try { if (!show(await load(address, { as: 'text' }), link.href)) location.href = link.href; } catch { location.href = link.href; }
    link.removeAttribute('aria-busy');
  });
}
