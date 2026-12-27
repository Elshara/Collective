// A link to a form or a list opens it in a dialog, so that nobody has to leave the page. With Ctrl or in a new tab, it is a
// link. Whoever chooses another kind of content, or more details, takes along what has been written.
import load from './load.js';
import open from './open.js';
import pour from './pour.js';

export default function ask(link) {
  link.addEventListener('click', async event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    if (link.getAttribute('aria-busy')) return;
    link.setAttribute('aria-busy', 'true');
    const address = new URL(link.href);
    address.searchParams.set('part', '1');
    try {
      const html = await load(address, { as: 'text' });
      // What belongs to a new version needs its looks and scripts: then it comes as a page
      if (document.body.dataset.isOld) { location.href = link.href; return; }
      const dialog = link.closest('dialog');
      link.closest('.menu-list[popover]')?.hidePopover();
      const menu = link.closest('details.menu');
      if (menu) menu.open = false;
      const from = link.closest('form.quick') ?? link.closest('.kind-row')?.closest('dialog, .card')?.querySelector('form');
      const written = from && new FormData(from);
      const before = part => { if (written) pour(written, part); };
      if (dialog?.fill) dialog.fill(html, before);
      else open(html, { before }).addEventListener('done', () => {
        if (from?.isConnected) from.dispatchEvent(new CustomEvent('done'));
        link.closest('.toast, .message')?.dispatchEvent(new Event('end'));
      });
    } catch (error) { if (error.html && error.status !== 404) open(error.html); else location.href = link.href; }
    link.removeAttribute('aria-busy');
  });
}
