// Puts contents into a box that somebody has opened, and lets them begin there: the box is named after its heading, and the keyboard goes to the first
// field. Without a field, or if it is wanted so, the heading is read first.
//
//     enter(dialog, inside, '<h2>Share</h2>…')    enter(panel, inside, nodes, { isHeadingFirst: true })
import wake from './wake.js';

export default function enter(box, inside, contents, { title = '', before = null, isHeadingFirst = false } = {}) {
  if (typeof contents === 'string') inside.innerHTML = contents; else inside.replaceChildren(...[contents].flat());
  before?.(inside);
  const heading = inside.querySelector('h1, h2');
  if (heading) heading.id ||= `${box.id || 'dialog'}-title`;
  box.removeAttribute(heading ? 'aria-label' : 'aria-labelledby');
  box.setAttribute(heading ? 'aria-labelledby' : 'aria-label', heading?.id ?? title);
  // What it is for is heard as well, before the keyboard goes on
  const says = inside.querySelector('[data-says]');
  if (says) { says.id ||= `${box.id || 'dialog'}-says`; box.setAttribute('aria-describedby', says.id); } else box.removeAttribute('aria-describedby');
  wake(inside);
  // With a finger, a field for searching would bring up the keys on the screen before anybody has seen what there is
  if (matchMedia('(pointer: coarse)').matches && inside.querySelector('form[role=search]')) isHeadingFirst = true;
  const first = (isHeadingFirst ? null : inside.querySelector('[autofocus], [data-first], .field :is(input:not([type=hidden], [hidden]), textarea, select), button.main-button')) ?? heading;
  if (first === heading && heading) heading.tabIndex = -1;
  inside.scrollTop = 0;
  first?.focus({ preventScroll: true });
}
