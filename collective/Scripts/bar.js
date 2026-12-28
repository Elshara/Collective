// The menu at the top of every page. A button shows what it holds right below the menu, for the page that is open; the same button, "Close" or Escape puts it away.
import panel from './panel.js';
import show from './show.js';

export default function bar(box) {
  const ways = [...box.querySelectorAll('.menu-way[data-opens]')];
  const tell = open => { for (const way of ways) way.setAttribute('aria-expanded', way === open ? 'true' : 'false'); };
  for (const way of ways) {
    way.setAttribute('role', 'button');
    way.addEventListener('keydown', event => { if (event.key === ' ') { event.preventDefault(); way.click(); } });
    way.addEventListener('click', async event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
      event.preventDefault();
      if (way.getAttribute('aria-busy')) return;
      const isOpen = way.getAttribute('aria-expanded') === 'true';
      if (panel.now && !panel.now.close()) return;
      if (isOpen) { way.focus({ preventScroll: true }); return; }
      way.setAttribute('aria-busy', 'true');
      // With a finger, a field would bring up the keys on the screen before anybody has seen what there is
      const open = await show(way.href, { from: way, isHeadingFirst: matchMedia('(pointer: coarse)').matches });
      way.removeAttribute('aria-busy');
      if (!open) return;
      tell(way);
      open.addEventListener('close', () => tell(null));
    });
  }
  tell(null);
  // Whatever is jumped to stands below the menu, however much of it is open
  const measure = () => document.documentElement.style.setProperty('--bar', `${Math.round(box.getBoundingClientRect().height)}px`);
  if (window.ResizeObserver) new ResizeObserver(measure).observe(box); else measure();
}
