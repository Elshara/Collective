// What a menu can do without the server: print the page, copy an address, find a function, show all keys, fill the whole screen. What a browser cannot do is not shown.
import t from './t.js';
import tell from './tell.js';

const of = () => { const of = document.querySelector('.menu-bar')?.dataset.of; return of ? `?of=${encodeURIComponent(of)}` : ''; };
const runs = {
  print: () => setTimeout(() => print()),
  copy: async button => { try { await navigator.clipboard.writeText(button.dataset.with); tell(t('Copied')); } catch { prompt(t('Copy this:'), button.dataset.with); } },
  find: async button => (await import('./show.js')).default(`/menu${of()}`, { from: button }),
  keys: async () => (await import('./Menu/allKeys.js')).default(),
  full: () => (document.fullscreenElement ? document.exitFullscreen() : document.documentElement.requestFullscreen()),
};

export default function run(button) {
  if (button.dataset.runs === 'full' && !document.fullscreenEnabled) { button.closest('li').hidden = true; return; }
  button.addEventListener('click', () => runs[button.dataset.runs]?.(button));
}
