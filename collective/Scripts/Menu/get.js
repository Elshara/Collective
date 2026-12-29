// Gets what a menu holds from the server, as a list that can be pulled down. The address is that of the page with the same.
//
//     const list = await get('/menu/file/new?of=%2Fphotos')
import load from '../load.js';

export default async function get(address) {
  const url = new URL(address, location.href);
  for (const [name, value] of [['as', 'pull'], ['part', '1']]) url.searchParams.set(name, value);
  const part = document.createElement('template');
  part.innerHTML = await load(url, { as: 'text' });
  return document.importNode(part.content.querySelector('[role=menu]'), true);
}
