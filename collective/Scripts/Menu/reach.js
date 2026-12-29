// The keys that lead to the menu, as people know them from their programs: Alt pressed alone, F10, or Alt and F9, and the same again to go back; Alt with the letter
// that is marked opens a menu at once. On a Mac, Option writes signs, so there it is Control, Option and the letter. Some browsers keep Alt with a letter for
// themselves; with Shift as well, it works everywhere.
// Alt with F10 leads to the toolbars. Keys that somebody has given to a function themselves come before all of these.
//
//     reach({ enter, leave, open: letter => …, isInside: () => …, signal })
import pressed from './pressed.js';
import rows from './rows.js';

export default function reach({ enter, leave, open, isInside, signal }) {
  const isMac = /mac|iphone|ipad/i.test(navigator.platform);
  const isOff = document.body.dataset.shortcuts === 'off';
  let isAlone = false;
  const turn = () => { if (isInside()) leave(); else enter(); };
  addEventListener('keydown', event => {
    const { key, altKey, ctrlKey, metaKey, shiftKey } = event;
    if (document.querySelector('dialog:modal')) { isAlone = false; return; }
    if (key === 'Alt') {
      if (!event.repeat) isAlone = !isMac && !isOff && !ctrlKey && !metaKey && !shiftKey && !event.getModifierState('AltGraph');
      // Otherwise the browser opens a menu of its own
      if (isAlone) event.preventDefault();
      return;
    }
    isAlone = false;
    if (metaKey || event.defaultPrevented) return;
    if (key === 'F10' && altKey && !ctrlKey && !shiftKey) { if (!event.target.closest?.('[contenteditable], .editor')) { event.preventDefault(); rows(); } return; }
    if (key === 'F9' && altKey && !ctrlKey && !shiftKey || key === 'F10' && !altKey && !ctrlKey && !shiftKey && !isOff) { event.preventDefault(); turn(); return; }
    if (isOff || !altKey || ctrlKey !== isMac || event.getModifierState('AltGraph')) return;
    const keys = (document.querySelector('.menu-bar')?.dataset.keys ?? '').split(' ');
    if (pressed(event).some(one => keys.includes(one))) return; // see shortcuts.js
    const letter = isMac || !/^\p{L}$/u.test(key) ? event.code.replace(/^Key/, '') : key;
    if (letter.length === 1 && open(letter.toLowerCase())) event.preventDefault();
  }, { capture: true, signal });
  addEventListener('keyup', event => {
    if (event.key !== 'Alt' || !isAlone) return;
    isAlone = false;
    event.preventDefault();
    turn();
  }, { capture: true, signal });
  for (const name of ['pointerdown', 'wheel', 'blur']) addEventListener(name, () => { isAlone = false; }, { capture: true, passive: true, signal });
}
