// Lets the arrow keys go through the buttons and links of a list, and a letter jump to the next one that begins with it. What can be unfolded opens with the arrow that
// leads into it, and closes with the other one, as in a tree of folders.
//
//     steps(inside)
export default function steps(panel) {
  const isSeen = one => one.checkVisibility?.() ?? !!one.offsetParent;
  panel.addEventListener('keydown', event => {
    if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || event.target.matches('input:not([type=checkbox], [type=radio]), textarea, select, [contenteditable], [contenteditable] *')) return;
    const here = document.activeElement;
    const [on, out] = document.documentElement.dir === 'rtl' ? ['ArrowLeft', 'ArrowRight'] : ['ArrowRight', 'ArrowLeft'];
    if (event.key === on || event.key === out) {
      const own = here?.matches('summary') ? here.parentElement : null;
      const around = (own ? own.parentElement : here)?.closest('details:not(.menu)');
      if (event.key === on && own && !own.open) own.open = true;
      else if (event.key === out && own?.open) own.open = false;
      else if (event.key === out && around && panel.contains(around)) around.querySelector('summary').focus();
      else return;
      event.preventDefault();
      return;
    }
    const all = [...panel.querySelectorAll('a[href], button:not(:disabled), summary')].filter(isSeen);
    if (!all.length) return;
    const at = all.indexOf(here);
    let to = { ArrowDown: at + 1, ArrowUp: at < 0 ? all.length - 1 : at - 1, Home: 0, End: all.length - 1 }[event.key];
    if (to === undefined && event.key.length === 1 && event.key.trim()) {
      const letter = event.key.toLocaleLowerCase();
      const next = [...all.slice(at + 1), ...all.slice(0, at + 1)].find(one => one.textContent.trim().toLocaleLowerCase().startsWith(letter));
      to = next ? all.indexOf(next) : undefined;
    }
    if (to === undefined) return;
    event.preventDefault();
    all[(to + all.length) % all.length].focus();
  });
}
