// The button with three dots: shows what can be done with a thing, straight below it.
import drop from './drop.js';
import load from './load.js';
import make from './make.js';
import steps from './steps.js';
import wake from './wake.js';

export default function offers(link) {
  link.setAttribute('aria-haspopup', 'true');
  link.setAttribute('role', 'button');
  let panel = null;
  link.addEventListener('click', async event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    if (panel?.matches(':popover-open')) { panel.hidePopover(); return; }
    link.setAttribute('aria-busy', 'true');
    try {
      const html = await load(`${link.href}&part=1`, { as: 'text' });
      panel?.remove();
      panel = make('div', { class: 'menu-list', 'aria-label': link.getAttribute('aria-label') });
      panel.innerHTML = html;
      steps(panel);
      drop(link, panel, { ended: () => link.setAttribute('aria-expanded', 'false') });
      link.setAttribute('aria-expanded', 'true');
      wake(panel);
      panel.querySelector('a, button')?.focus({ preventScroll: true });
    } catch { location.href = link.href; }
    link.removeAttribute('aria-busy');
  });
}
