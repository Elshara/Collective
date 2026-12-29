// Pulls down a menu that stands in no bar: the local menu of the one thing that somebody is on, or what can be done with a function in a toolbar. It stands at that thing,
// or where the mouse or the finger has been, and leads back to where somebody has come from.
//
//     local('/menu/local?about=25', { from: link })    local(address, { from: { x: 20, y: 40 }, back, to: ['menu:local/organise', 'deed:move'] })
import again from './again.js';
import down from './down.js';
import get from './get.js';
import room from '../room.js';
import wake from '../wake.js';
import where from './where.js';
import { keep } from './last.js';

let last = null; // the list from before: what has been taken from it may still be at work

export default async function local(address, { from, back = where(), to = null } = {}) {
  let list;
  try { list = await get(address); } catch { return; }
  last?.remove();
  last = list;
  room().append(list);
  await wake(list);
  const at = from instanceof Element ? again(from) ?? document.querySelector('#main') : from;
  down(list, { from: at, to, ended: (how, way) => {
    if (how === 'chosen') keep(() => local(address, { from, back, to: way }));
    if (how !== 'away') back(how);
  } });
}
