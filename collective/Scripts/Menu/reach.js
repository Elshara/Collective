// The keys that lead to the menu, as people know them from their programs: Alt pressed alone, F10, or Alt and F9, and the same again to go back; Alt with the letter
// that is marked opens a menu at once. On a Mac, Option writes signs, so there it is Control, Option and the letter. Some browsers keep Alt with a letter for
// themselves; with Shift as well, it works everywhere.
//
//     reach({ enter, leave, open: letter => …, isInside: () => … })
export default function reach({ enter, leave, open, isInside }) {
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
    if (metaKey) return;
    if (key === 'F9' && altKey && !ctrlKey && !shiftKey || key === 'F10' && !altKey && !ctrlKey && !shiftKey && !isOff) { event.preventDefault(); turn(); return; }
    if (isOff || !altKey || ctrlKey !== isMac || event.getModifierState('AltGraph')) return;
    const letter = isMac || !/^\p{L}$/u.test(key) ? event.code.replace(/^Key/, '') : key;
    if (letter.length === 1 && open(letter.toLowerCase())) event.preventDefault();
  }, true);
  addEventListener('keyup', event => {
    if (event.key !== 'Alt' || !isAlone) return;
    isAlone = false;
    event.preventDefault();
    turn();
  }, true);
  for (const name of ['pointerdown', 'wheel', 'blur']) addEventListener(name, () => { isAlone = false; }, { capture: true, passive: true });
}
