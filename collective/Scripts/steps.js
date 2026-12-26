// Lets the arrow keys go through the buttons and links of a menu.
//
//     steps(panel)
export default function steps(panel) {
  panel.addEventListener('keydown', event => {
    if (event.target.matches('input:not([type=checkbox], [type=radio]), textarea, select')) return;
    const all = [...panel.querySelectorAll('a[href], button:not(:disabled)')].filter(one => one.offsetParent);
    const at = all.indexOf(document.activeElement);
    const to = { ArrowDown: at + 1, ArrowUp: at - 1, Home: 0, End: all.length - 1 }[event.key];
    if (to === undefined || !all.length) return;
    event.preventDefault();
    all[(to + all.length) % all.length].focus();
  });
}
