// Gets the list that a title of the bar pulls down, and puts it behind that title. The local menu is about the thing on which somebody has just been, as with the key for
// menus, so it is asked for by its address; all others come in one go.
//
//     await behind(title, new URL('/menu/local?of=%2Fphotos&about=25', location.href))
import get from './get.js';
import lists from './lists.js';
import wake from '../wake.js';

const kept = { address: '', list: null };
for (const name of ['done', 'walk']) document.addEventListener(name, () => { kept.address = ''; }); // each entry says how it is now

export default async function behind(title, address) {
  const usual = (await lists())?.get(title.dataset.menu);
  let list = usual;
  if (address.searchParams.has('about')) {
    if (kept.address !== address.href) {
      try { Object.assign(kept, { list: await get(address), address: address.href }); } catch { return usual; }
      kept.list.popover = 'manual';
      await wake(kept.list);
    }
    list = kept.list;
  }
  if (list && title.nextElementSibling !== list) {
    title.parentElement.querySelector(':scope > .pull')?.remove();
    title.after(list);
  }
  return list;
}
