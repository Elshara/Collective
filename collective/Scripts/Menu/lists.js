// Gets what all menus at the top hold, in one go, as soon as somebody comes near them, and puts each list behind its title. When something has been done since, it is
// asked for anew, because each entry says how it is now.
//
//     (await lists())?.get('file')
import load from '../load.js';
import wake from '../wake.js';

let coming = null;
for (const name of ['done', 'walk']) document.addEventListener(name, () => { coming = null; });

export default function lists() {
  return coming ??= (async () => {
    const box = document.querySelector('.menu-bar');
    const address = new URL('/menu', location.href);
    for (const [name, value] of Object.entries({ as: 'bar', part: '1', of: box?.dataset.of ?? '' })) if (value) address.searchParams.set(name, value);
    let html;
    try { html = await load(address, { as: 'text', isQuiet: true }); } catch { coming = null; return null; }
    const part = document.createElement('template');
    part.innerHTML = html;
    const all = new Map([...document.importNode(part.content, true).children].map(one => [one.dataset.menu, one.firstElementChild]));
    const behind = new Map([...box.querySelectorAll('.menu-way[data-menu]')].filter(title => all.has(title.dataset.menu)).map(title => {
      const list = all.get(title.dataset.menu);
      title.parentElement.querySelector(':scope > .pull')?.remove();
      list.popover = 'manual';
      title.after(list);
      return [title.dataset.menu, list];
    }));
    await wake(box);
    return behind;
  })();
}
