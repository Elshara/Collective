// Gives life to a part of a page: an element with data-does="ask" is handed to the function in ask.js, once.
//
//     wake(document)    wake(dialog)
import when from './when.js';

const awake = new WeakSet();

export default function wake(part) {
  for (const element of part.querySelectorAll('[data-only="with-script"]')) element.hidden = false;
  for (const element of [part, ...part.querySelectorAll('[data-does]')]) {
    if (!element.dataset?.does || awake.has(element)) continue;
    awake.add(element);
    for (const name of element.dataset.does.split(' ')) import(`./${name}.js`).then(script => script.default(element)).catch(error => console.error(`${name}:`, error));
  }
  for (const form of new Set([...part.querySelectorAll('[data-when]')].map(row => row.closest('form')))) if (form) when(form);
}
