// What a menu can do without the server: print the page, copy an address, open it in a tab of its own, find a function, show all keys, fill the whole screen, give way to
// the menu of the browser. What a browser cannot do is not shown.
import t from './t.js';
import tell from './tell.js';

const of = () => { const of = document.querySelector('.menu-bar')?.dataset.of; return of ? `?of=${encodeURIComponent(of)}` : ''; };
const runs = {
  print: () => setTimeout(() => print()),
  copy: async button => { try { await navigator.clipboard.writeText(button.dataset.with); tell(t('Copied')); } catch { prompt(t('Copy this:'), button.dataset.with); } },
  find: async button => (await import('./show.js')).default(`/menu${of()}`, { from: button }),
  keys: async () => (await import('./Menu/allKeys.js')).default(),
  tab: button => open(button.dataset.with, '_blank', 'noopener'),
  native: async () => { (await import('./context.js')).native(); tell(matchMedia('(hover: none)').matches ? t('Now let your finger rest on it once more: this time, the browser opens its own menu.') : t('Now press the key for menus once more, or the right button: this time, the browser opens its own.')); },
  full: () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()),
};

export default function run(button) {
  if (button.dataset.runs === 'full' && !document.fullscreenEnabled) { button.closest('li').hidden = true; return; }
  button.addEventListener('click', () => runs[button.dataset.runs]?.(button));
}
