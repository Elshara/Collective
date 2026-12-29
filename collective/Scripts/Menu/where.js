// Remembers where somebody is working, and returns a function that leads back to there. If nothing on the page has the keyboard, it is the place where it was last.
//
//     const back = where(); …; back();
import again from './again.js';

const isMenu = one => !!one.closest?.('.menu-bar, .pull, [role=toolbar][data-toolbar]');
let last = null;
document.addEventListener('focusin', event => { if (!isMenu(event.target)) last = event.target; });

export default function where() {
  const here = document.activeElement;
  const place = here && here !== document.body && !isMenu(here) ? here : last;
  return () => (again(place) ?? document.querySelector('#main'))?.focus({ preventScroll: true });
}
