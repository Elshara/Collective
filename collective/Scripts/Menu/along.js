// Opens the menus along a way, by the short names of their entries, and puts the keyboard on the last of them. Where nothing can be pulled down, such as on a phone, the
// menu to which the address leads stands in the window.
//
//     along(['menu:file', 'menu:file/new', 'add:event'], '/menu/file/new')
import local from './local.js';

let bar = null;

/** The bar at the top says how one of its menus is opened: (title, to) → whether it could. */
export const opens = open => { bar = open; };

export default async function along([title, ...to], address) {
  const url = new URL(address, location.href);
  const about = url.searchParams.get('about');
  // The menu of a thing in a list, or on a page, comes down there
  if (title === 'menu:local' && about && HTMLElement.prototype.showPopover) {
    url.pathname = '/menu/local';
    const one = document.querySelector(`#main [data-idea="${CSS.escape(about)}"]`);
    local(url, { from: one?.querySelector('a[href]') ?? one ?? document.querySelector('#main'), to });
    return;
  }
  if (!bar?.(title, to)) (await import('../show.js')).default(address);
}
