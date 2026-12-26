// A menu made of <details>: closes when somebody clicks elsewhere, presses Escape or moves on with the keyboard.
import steps from './steps.js';

export default function menu(details) {
  const summary = details.querySelector('summary');
  const isIn = target => target instanceof Node && details.contains(target);
  document.addEventListener('pointerdown', event => { if (details.open && !isIn(event.target)) details.open = false; });
  details.addEventListener('focusout', event => { if (event.relatedTarget && !isIn(event.relatedTarget)) details.open = false; });
  details.addEventListener('keydown', event => {
    if (event.key === 'Escape' && details.open) { details.open = false; summary.focus(); event.stopPropagation(); }
  });
  steps(details);
}
