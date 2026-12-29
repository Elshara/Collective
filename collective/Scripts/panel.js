// Opens questions, or what somebody can choose, in a dialog above the page. The keyboard stays inside of it, and is back where it was as soon as it closes. What is
// opened from inside takes its place, and "Back" leads to what was there before. Escape goes back as well, and closes it in the end. What has come out of a menu can lead
// back into it, to the very function that has been taken there (see returns.js).
//
//     const box = panel('<h2>What do you want to add?</h2>…', { from: button, address: '/add' })    panel.now?.close()
import again from './Menu/again.js';
import enter from './enter.js';
import icon from './icon.js';
import last from './Menu/last.js';
import make from './make.js';
import steps from './steps.js';
import t from './t.js';
import where from './Menu/where.js';

const page = document.documentElement;

/** Makes the dialog. */
function build(from) {
  const inside = make('div', { class: 'panel-inside' });
  const back = make('button', { type: 'button', class: 'plain small-button panel-back', hidden: true, onclick: () => box.back() }, icon('chevron-left'), t('Back'));
  const box = make('dialog', { class: 'panel', id: 'panel' }, back, make('button', { type: 'button', class: 'plain round panel-close', 'aria-label': t('Close'), onclick: () => box.close() }, icon('close')), inside);
  const before = []; // what was open before, the last one at the end
  const home = where();
  const opener = from instanceof Element && from.checkVisibility?.() ? from : null;
  const menu = from instanceof Element && from.closest('[role=menu]') ? last() : null; // opens the menu again from which it has come
  let now = { address: '' };
  let hasChanged = false; // something has been done since: then what was there before is asked for again
  const mayLeave = () => !inside.querySelector('form.is-touched') || confirm(t('Leave it without saving?'));
  const step = () => { if (before.length) box.back(); else box.close(); };

  box.fill = (contents, { address = '', isDeeper = false, isAside = false, isHeadingFirst = false } = {}) => {
    if (isDeeper) before.push({ ...now, nodes: [...inside.childNodes], focus: document.activeElement, scroll: inside.scrollTop }); else before.length = 0;
    now = { address, isAside };
    back.hidden = !before.length;
    enter(box, inside, contents, { isHeadingFirst });
  };
  box.back = async () => {
    if (!mayLeave()) return;
    const last = before.pop();
    if (!last) { box.close(true); return; }
    back.hidden = !before.length;
    now = { address: last.address };
    let html = null;
    if (hasChanged && last.address) {
      const address = new URL(last.address, location.href);
      address.searchParams.set('part', '1');
      try { html = await (await import('./load.js')).default(address, { as: 'text', isQuiet: true }); } catch { /* what was there is better than nothing */ }
    }
    // What was unfolded is unfolded again, and the keyboard goes back to what led on
    const title = one => one.querySelector(':scope > summary')?.textContent.trim();
    const opened = last.nodes.flatMap(one => (one.querySelectorAll ? [...one.querySelectorAll('details[open]')] : [])).map(title);
    const [href, text] = [last.focus?.getAttribute?.('href'), last.focus?.textContent];
    enter(box, inside, html ?? last.nodes, { isHeadingFirst: true });
    if (html !== null) for (const one of inside.querySelectorAll('details:not([open])')) if (opened.includes(title(one))) one.open = true;
    const focus = html === null ? last.focus : [...inside.querySelectorAll('a[href], button')].find(one => (href ? one.getAttribute('href') === href : one.textContent === text));
    inside.scrollTop = last.scroll;
    if (focus?.isConnected) focus.focus({ preventScroll: true });
  };
  // What has been asked here is done
  box.finish = () => { if (now.isAside && before.length) box.back(); else box.close(true); };
  // Back into the menu: the window closes, and leaves the page as it was. Where the menu has been in this window itself, such as on a phone, it is there again
  box.leave = (go, { isSame = false } = {}) => {
    if (isSame && before.length && new URL(before.at(-1).address || '/', location.href).pathname.startsWith('/menu')) { box.back(); return; }
    if (box.close() !== false) (isSame && menu ? menu : go)();
  };
  let isGone = false;
  const end = () => {
    if (isGone) return;
    isGone = true;
    panel.now = null;
    // A message with a way back must not go with it
    const said = [...box.querySelectorAll(':scope > .toasts > section')];
    box.remove();
    // In another language, or from right to left, everything is new
    if (page.dataset.isTurned) { location.reload(); return; }
    document.querySelector('#toasts')?.append(...said);
    const to = opener && again(opener);
    if (to) to.focus({ preventScroll: true }); else home();
  };
  box.close = (isSure = false) => {
    if (!isSure && !mayLeave()) return false;
    HTMLDialogElement.prototype.close.call(box);
    end();
    return true;
  };
  box.addEventListener('close', event => { if (event.target === box) end(); });
  box.addEventListener('keydown', event => {
    if (event.key !== 'Escape' || event.defaultPrevented || document.querySelector(':popover-open, details.menu[open]')) return;
    event.preventDefault();
    step();
  });
  // Phones have a gesture, or a button, for going back
  box.addEventListener('cancel', event => { if (event.target === box) { event.preventDefault(); step(); } });
  box.addEventListener('pointerdown', event => {
    const edge = box.getBoundingClientRect();
    if (event.target === box && (event.clientX < edge.left || event.clientX > edge.right || event.clientY < edge.top || event.clientY > edge.bottom)) box.close();
  });
  // Both say that something has been done
  box.addEventListener('done', () => { hasChanged = true; });
  box.addEventListener('walk', event => { if (event.detail.message) hasChanged = true; });
  box.addEventListener('click', event => { if (event.target.closest('[data-closes]:not(form)')) { event.preventDefault(); step(); } });
  box.addEventListener('input', event => event.target.form?.dataset.does !== 'find' && event.target.form?.classList.add('is-touched'));
  // What has been unfolded comes into sight, as far as there is room for it
  inside.addEventListener('toggle', event => {
    if (!event.target.open || !event.target.matches('details:not(.menu)')) return;
    const [one, all] = [event.target.getBoundingClientRect(), inside.getBoundingClientRect()];
    if (one.bottom > all.bottom) inside.scrollBy({ top: Math.min(one.bottom - all.bottom + 24, one.top - all.top - 12), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  }, true);
  steps(inside);
  document.body.append(box);
  box.showModal();
  return box;
}

export default function panel(contents, { from = null, ...look } = {}) {
  const box = panel.now ?? (panel.now = build(from));
  box.fill(contents, look);
  return box;
}
panel.now = null;
