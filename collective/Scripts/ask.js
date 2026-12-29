// A link to questions, or to what somebody can choose, opens them in a dialog, so that nobody has to leave the page. With Ctrl or in a new tab, it is a link. What is asked
// only in passing ("data-aside") leads back to what was in the dialog before, as soon as it has been answered.
import show from './show.js';

export default function ask(link) {
  link.addEventListener('click', async event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    if (link.getAttribute('aria-busy')) return;
    link.setAttribute('aria-busy', 'true');
    link.closest('.menu-list[popover]')?.hidePopover();
    const menu = link.closest('details.menu');
    if (menu) menu.open = false;
    const message = link.closest('.toast, .message');
    (await show(link.href, { from: link, isAside: 'aside' in link.dataset }))?.addEventListener('done', () => message?.dispatchEvent(new Event('end')));
    link.removeAttribute('aria-busy');
  });
}
