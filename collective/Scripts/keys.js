// A field for a key: whoever presses two of Alt, Ctrl and Shift together with a letter or a number, or a key like F7, finds that written there, and hears it. A single
// letter is written as anywhere else, and what the browser does with Ctrl alone, such as pasting, still works.
//
//     <input data-does="keys">
import pressed from './Menu/pressed.js';
import make from './make.js';

export default function keys(field) {
  const heard = make('span', { class: 'only-heard', role: 'status' });
  field.after(heard);
  field.addEventListener('keydown', event => {
    const [name] = pressed(event).filter(one => /(^|\+)(\p{Lu}|\p{Lo}|\d|F\d{1,2})$/u.test(one));
    const isKey = /^F\d/.test(event.key) ? !/^(F1|F5|F6|F1[0-2])$/.test(name) : name?.split('+').length > 2;
    if (!name || !isKey) return;
    event.preventDefault();
    field.value = heard.textContent = name;
    field.dispatchEvent(new Event('input', { bubbles: true }));
  });
}
