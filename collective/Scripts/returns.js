// Leads back into the menu, to the function from which somebody has come: the menus come down along the way that the link says (see Menu/crumbs.php), and the keyboard is on
// that function. A window closes before, and leaves the page as it was. Without scripts, the link leads to the page of that menu.
import along from './Menu/along.js';

export default function returns(link) {
  link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    const way = link.dataset.returns.split(' ').map(decodeURIComponent);
    const box = link.closest('dialog');
    if (!box?.leave) along(way, link.href); else box.leave(() => along(way, link.href), { isSame: link.matches('.button') });
  });
}
