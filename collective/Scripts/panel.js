// Opens what the menu holds, right below its buttons: in the page, above nothing and in front of nothing. What is opened from inside of it takes its place, and
// "Back" leads to what was there before. Escape goes back as well, and closes it in the end; then the keyboard is where it was.
//
//     const box = panel('<h2>What do you want to add?</h2>…', { from: button, address: '/add' })    panel.now?.close()
import enter from './enter.js';
import icon from './icon.js';
import make from './make.js';
import steps from './steps.js';
import t from './t.js';

const page = document.documentElement;

/** Makes the box below the menu. */
function build(from) {
  const bar = document.querySelector('.menu-bar') ?? document.body.insertBefore(make('div', { class: 'menu-bar' }), document.body.firstChild);
  const inside = make('div', { class: 'panel-inside' });
  const back = make('button', { type: 'button', class: 'plain small-button panel-back', hidden: true, onclick: () => box.back() }, icon('chevron-left'), t('Back'));
  const box = make('section', { class: 'panel', id: 'panel' }, back, make('button', { type: 'button', class: 'plain round panel-close', 'aria-label': t('Close'), onclick: () => box.close() }, icon('close')), inside);
  const before = []; // what was open before, the last one at the end
  let now = { address: '' };
  let hasChanged = false; // something has been done since: then what was there before is asked for again
  const mayLeave = () => !inside.querySelector('form.is-touched') || confirm(t('Leave it without saving?'));

  box.fill = (contents, { address = '', isDeeper = false, isHeadingFirst = false } = {}) => {
    if (isDeeper) before.push({ ...now, nodes: [...inside.childNodes], focus: document.activeElement, scroll: inside.scrollTop }); else before.length = 0;
    now = { address };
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
    enter(box, inside, html ?? last.nodes, { isHeadingFirst: true });
    // The keyboard goes back to what led on
    const [href, text] = [last.focus?.getAttribute?.('href'), last.focus?.textContent];
    const focus = html === null ? last.focus : [...inside.querySelectorAll('a[href], button')].find(one => href ? one.getAttribute('href') === href : one.textContent === text);
    inside.scrollTop = last.scroll;
    if (focus?.isConnected) focus.focus({ preventScroll: true });
  };
  box.close = (isSure = false) => {
    if (!isSure && !mayLeave()) return false;
    const hadFocus = box.contains(document.activeElement) || document.activeElement === document.body;
    box.remove();
    panel.now = null;
    bar.style.removeProperty('--panel');
    document.removeEventListener('keydown', press);
    box.dispatchEvent(new CustomEvent('close'));
    // In another language, or from right to left, everything is new
    if (page.dataset.isTurned) { location.reload(); return true; }
    if (hadFocus) {
      const link = from?.getAttribute?.('href');
      const again = from?.isConnected ? from : link && document.querySelector(`a[href="${CSS.escape(link)}"]`);
      (again || document.querySelector('#main'))?.focus({ preventScroll: true });
    }
    requestAnimationFrame(() => requestAnimationFrame(() => { if (!panel.now) page.classList.remove('has-panel'); }));
    return true;
  };
  const press = event => {
    if (event.key !== 'Escape' || event.defaultPrevented || document.querySelector('dialog[open], :popover-open, details.menu[open]')) return;
    event.preventDefault();
    if (before.length) box.back(); else box.close();
  };
  document.addEventListener('keydown', press);
  // Both say that something has been done
  box.addEventListener('done', () => { hasChanged = true; });
  box.addEventListener('walk', event => { if (event.detail.message) hasChanged = true; });
  box.addEventListener('click', event => { if (event.target.closest('[data-closes]:not(form)')) { event.preventDefault(); box.back(); } });
  box.addEventListener('input', event => event.target.form?.classList.add('is-touched'));
  // What has been unfolded comes into sight, as far as there is room for it
  inside.addEventListener('toggle', event => {
    if (!event.target.open || !event.target.matches('details:not(.menu)')) return;
    const [one, all] = [event.target.getBoundingClientRect(), inside.getBoundingClientRect()];
    if (one.bottom > all.bottom) inside.scrollBy({ top: Math.min(one.bottom - all.bottom + 24, one.top - all.top - 12), behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  }, true);
  steps(inside);
  // The page moves down by as much as the panel needs, and up again: nothing is covered, and nobody loses their place
  page.classList.add('has-panel');
  bar.append(box);
  return box;
}

export default function panel(contents, { from = null, ...look } = {}) {
  const box = panel.now ?? (panel.now = build(from));
  box.fill(contents, look);
  return box;
}
panel.now = null;
