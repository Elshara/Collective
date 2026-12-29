// Gets every function that has a key, from the server, as a list that nobody sees: for keys whose function stands in no menu that is there at the moment. With the number
// of an idea, they are about that one.
import get from './get.js';
import room from '../room.js';
import wake from '../wake.js';

let last = null;

export default async function byKey(about = '') {
  const address = new URL('/menu/own/keys', location.href);
  for (const [name, value] of Object.entries({ about, of: document.querySelector('.menu-bar')?.dataset.of })) if (value) address.searchParams.set(name, value);
  let list;
  try { list = await get(address); } catch { return null; }
  last?.remove();
  last = list;
  list.popover = 'manual';
  room().append(list);
  await wake(list);
  return list;
}
