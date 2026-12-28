// Lets the arrow keys go through the buttons and links of a menu, and a letter jump to the next one that begins with it.
//
//     steps(panel)
export default function steps(panel) {
  panel.addEventListener('keydown', event => {
    if (event.defaultPrevented || event.ctrlKey || event.metaKey || event.altKey || event.target.matches('input:not([type=checkbox], [type=radio]), textarea, select, [contenteditable], [contenteditable] *')) return;
    const all = [...panel.querySelectorAll('a[href], button:not(:disabled), summary')].filter(one => one.offsetParent);
    if (!all.length) return;
    const at = all.indexOf(document.activeElement);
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
