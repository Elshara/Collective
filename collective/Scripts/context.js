// The key for menus, Shift and F10, the right button of the mouse, or a finger that is held down: all of them open the local menu, the same that stands among the menus at
// the top (see Menus/local). It is about the idea below, and beside all ideas about the page that is open. On a function in a toolbar or in the list of all functions, or on
// the title of a menu, it says what that does, and where it can be put. Alt and F10 open the menus at the top, see Menu/reach.js.
//
// The browser keeps its own menu wherever that knows more: where somebody writes, at links and pictures inside of a text, where something is selected, and when a finger
// rests on a text (then it wants to select). With Shift and the right button it comes everywhere; by keyboard, after "The menu of the browser" at the end of the local
// menu, with the next press.
import thingOf from './Menu/on.js';

let isNative = false;

/** With the next press, the browser opens its own menu. */
export const native = (is = true) => { isNative = is; document.body.classList.toggle('is-native', is); };

export default function context() {
  if (!document.body.hasAttribute('data-local') || !HTMLElement.prototype.showPopover) return;
  const isMac = /mac/i.test(navigator.platform);
  if (/^iP/.test(navigator.platform) || isMac && navigator.maxTouchPoints > 1) import('./hold.js').then(({ default: hold }) => hold());
  // On a Mac, browsers have no key for menus. The one that works everywhere else is understood there as well
  if (isMac) addEventListener('keydown', event => {
    if (event.key !== 'F10' || !event.shiftKey || event.altKey || event.ctrlKey || event.metaKey || event.defaultPrevented) return;
    event.preventDefault();
    (document.activeElement ?? document.body).dispatchEvent(new MouseEvent('contextmenu', { bubbles: true, cancelable: true }));
  });
  document.addEventListener('contextmenu', async event => {
    const { target, clientX: x, clientY: y } = event;
    const main = document.querySelector('#main');
    const tool = target instanceof Element ? target.closest('[data-key]:is(.tool, .menu-way, .way)') : null;
    if (event.defaultPrevented || !(target instanceof Element) || event.shiftKey && event.button === 2) return;
    if (isNative) { setTimeout(native, 1000, false); return; }
    if (!tool && target !== document.body && !main?.contains(target) || target.closest('input, textarea, select, audio, video, iframe, .prose :is(a, img), [contenteditable], [role=menu]')) return;
    if (event.pointerType === 'touch' && target.closest('.prose')) return;
    const selected = getSelection();
    if (selected && !selected.isCollapsed && selected.containsNode(target, true)) return;
    event.preventDefault();
    const of = document.querySelector('.menu-bar')?.dataset.of;
    const address = new URL(tool ? '/menu/own/put' : '/menu/local', location.href);
    const given = tool ? { what: tool.dataset.key, in: tool.closest('[data-toolbar]')?.dataset.toolbar, of } : { ...thingOf(target), of };
    for (const [name, value] of Object.entries(given)) if (value) address.searchParams.set(name, value);
    const [{ default: local }, { default: where }] = await Promise.all([import('./Menu/local.js'), import('./Menu/where.js')]);
    // With a key, the menu stands at what has the keyboard; with a finger or the mouse, where it has been
    const isKey = event.button !== 2 && event.pointerType !== 'touch' && !event.ctrlKey;
    const here = document.activeElement;
    const back = where();
    local(address, { from: isKey && here && here !== document.body && here !== main ? here : { x, y }, back: how => { if (isKey && tool?.isConnected && how !== 'chosen') tool.focus(); else back(); } });
  });
}
