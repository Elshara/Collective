// The right button of the mouse, the key for menus, Shift and F10, or a finger that is held down: all of them show what can be done with the idea below. Beside all
// ideas, they show every menu of the page; on a function in a toolbar or in the list of all functions, or on the title of a menu, where that can be put. The menu of the browser comes as always in fields, at links and pictures inside of a text, where something is selected, when
// a finger rests on a text (then it wants to select), and everywhere with Shift and the right button.
import room from './room.js';

let last = null;

export default function context() {
  if (!document.body.dataset.person || !HTMLElement.prototype.showPopover) return;
  document.addEventListener('contextmenu', async event => {
    const { target, clientX: x, clientY: y } = event;
    const main = document.querySelector('#main');
    const tool = target instanceof Element ? target.closest('[data-key]:is(.tool, .menu-way, .way)') : null;
    if (event.defaultPrevented || !(target instanceof Element) || event.shiftKey && event.button === 2) return;
    if (!tool && target !== document.body && !main?.contains(target) || target.closest('input, textarea, select, audio, video, iframe, .prose :is(a, img), [contenteditable], [role=menu]')) return;
    if (event.pointerType === 'touch' && target.closest('.prose')) return;
    const selected = getSelection();
    if (selected && !selected.isCollapsed && selected.containsNode(target, true)) return;
    event.preventDefault();
    const idea = target.closest('[data-idea]')?.dataset.idea;
    const holder = target.closest('[data-in]')?.dataset.in;
    const of = document.querySelector('.menu-bar')?.dataset.of;
    const address = new URL(tool ? '/menu/own/put' : (idea ? '/menu/one' : '/menu'), location.href);
    const given = tool ? { what: tool.dataset.key, in: tool.closest('[data-toolbar]')?.dataset.toolbar, of } : { about: idea, in: idea && holder !== idea ? holder : null, of };
    for (const [name, value] of Object.entries(given)) if (value) address.searchParams.set(name, value);
    const [{ default: get }, { default: down }, { default: where }, { default: wake }] = await Promise.all([import('./Menu/get.js'), import('./Menu/down.js'), import('./Menu/where.js'), import('./wake.js')]);
    // With a key, the menu stands at what has the keyboard; with a finger or the mouse, where it has been
    const isKey = event.button !== 2 && event.pointerType !== 'touch' && !event.ctrlKey;
    const here = document.activeElement;
    const back = where();
    let list;
    try { list = await get(address); } catch { return; }
    last?.remove();
    last = list;
    room().append(list);
    await wake(list);
    down(list, { from: isKey && here && here !== document.body && here !== main ? here : { x, y }, ended: how => { if (how === 'away') return; if (isKey && tool?.isConnected && how !== 'chosen') tool.focus(); else back(); } });
  });
}
