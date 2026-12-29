// One question after the other: what comes next takes the place of what has been answered, on a page, in a dialog and in the
// conversation. "Previous", and every value that can be changed, lead to their question in the same way.
import load from './load.js';
import make from './make.js';
import refresh from './refresh.js';
import tell from './tell.js';
import wake from './wake.js';

let isListening = false;

export default function walk(wizard) {
  const box = wizard.closest('dialog');
  const step = address => new URL(address, location.href).searchParams.get('step') ?? '';
  const at = wizard.dataset.at ?? step(location.href); // the question that is there now
  const show = (html, address) => {
    const next = make('div', {});
    next.innerHTML = html;
    const part = next.querySelector('.wizard');
    if (!part) return false;
    part.className = wizard.className;
    part.dataset.at = address ? step(address) : '';
    // What it is about may have another name now
    const [was, is] = [wizard.dataset.title, part.dataset.title];
    if (was && is && was !== is) {
      for (const one of (box ?? document).querySelectorAll('h1, h2')) if (one.textContent.trim() === was) {
        one.textContent = is;
        if (!one.closest('.wizard')) one.parentElement.querySelector(':scope > :is(h1, h2) ~ p')?.remove(); // what was said about it before
      }
      if (!box) document.title = document.title.replace(was, () => is);
    }
    wizard.replaceWith(part);
    wake(part);
    // The first thing that can be answered; where buttons are the answers, the one that is there already (it says what the question is), or else the question itself.
    // Back among the values, it goes on where it was
    const heading = part.querySelector('.ask-title');
    const first = part.querySelector('[autofocus], [data-first], .field :is(input:not([type=hidden], [hidden]), textarea, select)') ?? heading
      ?? (at && [...part.querySelectorAll('a[data-walks]')].find(one => step(one.href) === at) || part.querySelector('a, button'));
    if (first === heading && heading) heading.tabIndex = -1;
    first?.focus({ preventScroll: true });
    if (box) { (box.querySelector('.panel-inside') ?? box).scrollTop = 0; first?.scrollIntoView({ block: 'nearest' }); }
    else if (part.getBoundingClientRect().top < (document.querySelector('.menu-bar')?.offsetHeight ?? 0)) part.scrollIntoView({ block: 'start' });
    // The button of the browser goes back to the question before
    if (!box && address && !part.closest('.talk-log')) {
      history.pushState(null, '', address);
      if (!isListening) { isListening = true; addEventListener('popstate', () => location.reload()); }
    }
    return true;
  };
  wizard.addEventListener('walk', event => {
    const { next, address, message, ways, renews } = event.detail;
    if (!show(next, address) || !message) return;
    tell(message, { ways, of: 'walk' });
    // What was said about the step before does not stand above it any more: "Undo" there would mean something else than here
    if (!box) document.querySelector('main [data-does=said]')?.remove();
    // The page below the dialog shows at once what has been changed
    if (box || renews) refresh();
  });
  wizard.addEventListener('click', async event => {
    const link = event.target.closest('a[data-walks]');
    if (!link || event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    if (link.dataset.walks === 'back') { if (box) { event.preventDefault(); (box.back ?? box.close).call(box); } return; }
    event.preventDefault();
    if (link.getAttribute('aria-busy')) return;
    link.setAttribute('aria-busy', 'true');
    const address = new URL(link.href);
    address.searchParams.set('part', '1');
    try { if (!show(await load(address, { as: 'text' }), link.href)) location.href = link.href; } catch { location.href = link.href; }
    link.removeAttribute('aria-busy');
  });
}
