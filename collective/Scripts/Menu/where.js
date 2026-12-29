// Remembers where somebody is working, and returns a function that leads back to there. If nothing on the page has the keyboard, it is the place where it was last.
//
//     const back = where(); …; back();    place()?.closest('[data-idea]')
import again from './again.js';

const isMenu = one => !!one.closest?.('.menu-bar, .pull, [role=toolbar][data-toolbar]');
let last = null;
document.addEventListener('focusin', event => { if (!isMenu(event.target)) last = event.target; });

/** Returns what has the keyboard, or had it before it went into a menu. */
export function place() {
  const here = document.activeElement;
  return here && here !== document.body && !isMenu(here) ? here : last;
}

export default function where() {
  const from = place();
  return () => (again(from) ?? document.querySelector('#main'))?.focus({ preventScroll: true });
}
