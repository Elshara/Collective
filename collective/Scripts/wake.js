// Gives life to a part of a page: an element with data-does="ask" is handed to the function in ask.js, once.
//
//     wake(document)    await wake(menu)    // when it is all awake
import things from './Menu/things.js';
import when from './when.js';

const awake = new WeakSet();

export default async function wake(part) {
  for (const element of part.querySelectorAll('[data-only="with-script"]')) element.hidden = false;
  things(part);
  for (const form of new Set([...part.querySelectorAll('[data-when]')].map(row => row.closest('form')))) if (form) when(form);
  const asleep = [part, ...part.querySelectorAll('[data-does]')].filter(element => element.dataset?.does && !awake.has(element));
  for (const element of asleep) awake.add(element);
  const start = async (element, name) => {
    try { (await import(`./${name}.js`)).default(element); } catch (error) { console.error(`${name}:`, error); }
  };
  const does = element => element.dataset.does.split(' ');
  // Rows are copied to make more of them. So they come first, the outer ones before the inner ones, while nothing in them has changed yet.
  for (const element of asleep.filter(one => does(one).includes('rows'))) await start(element, 'rows');
  await Promise.all(asleep.flatMap(element => does(element).filter(name => name !== 'rows').map(name => start(element, name))));
}
