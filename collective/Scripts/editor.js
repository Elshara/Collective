// Makes a text box an editor in which people see what they write. Small ones begin when somebody goes to them, so that a page
// with many of them stays light. Without this script, the text box itself takes Markdown, BBCode and HTML.
export default function editor(box) {
  const area = box.querySelector('textarea');
  let isStarted = false;
  const start = async wantsFocus => {
    if (isStarted) return;
    isStarted = true;
    try {
      const made = await (await import('./Editor/start.js')).default(box, area);
      if (wantsFocus) made.focus();
    } catch (error) {
      box.classList.remove('is-asleep'); // the text box itself still works, with a choice of how it is written
      throw error;
    }
  };
  if (box.dataset.size === 'small' || !box.offsetParent) {
    box.classList.add('is-asleep');
    box.addEventListener('focusin', () => start(true), { once: true });
    area.addEventListener('written', () => { if (area.value) start(false); });
    if (box.contains(document.activeElement)) start(true); // a dialog has put the cursor here already
    else if (box.offsetParent && area.value.trim()) start(false); // there is something in it already
  } else start(document.activeElement === area);
}
