// Lets each idea on the page have the keyboard, without a stop of its own on the way with the Tab key. Whoever reads a list word by word, with a reading cursor that is not
// the keyboard, is then on that idea as soon as the key for menus is pressed, also in the middle of a text, where nothing else could have the keyboard.
//
//     things(document)    things(fresh)
export default function things(part) {
  if (!document.body.hasAttribute('data-local')) return;
  for (const one of part.querySelectorAll('[data-idea]:not([tabindex], a, button)')) one.tabIndex = -1;
}
