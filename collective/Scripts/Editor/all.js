// Shows every tool with its name and its keys, and finds them by words. Here people choose what is on their own bar.
//
//     all(editor, button)
import button from './button.js';
import drop from '../drop.js';
import icon from '../icon.js';
import make from '../make.js';
import range from './range.js';
import around from './around.js';
import t from '../t.js';

export default function all(editor, anchor) {
  const { groups, tools } = editor;
  const isRich = editor.mode === 'rich';
  const here = isRich ? range(editor).startContainer : null;
  const fits = tool => (isRich ? !tool.needs || around(editor, here, tool.needs) : tool.everywhere || tool.signs || tool.asks || tool.puts);
  const search = make('input', { type: 'search', placeholder: t('Find a tool'), 'aria-label': t('Find a tool'), autocomplete: 'off' });
  const list = make('div', { class: 'editor-all-list' });
  const nothing = make('p', { class: 'quiet', hidden: true }, t('Nothing found.'));
  let isChoosing = false;
  const fill = () => {
    const onBar = editor.onBar();
    let lately = [];
    try { lately = (localStorage.getItem('editor lately') ?? '').split(' ').filter(name => tools[name] && fits(tools[name])).slice(0, 6); } catch { /* private window */ }
    const tile = name => {
      if (isChoosing) return make('label', { class: 'tick', 'data-words': `${tools[name].title} ${tools[name].words}`.toLowerCase() }, make('input', { type: 'checkbox', checked: onBar.includes(name), value: name, onchange: () => editor.putOnBar(Object.keys(tools).filter(one => list.querySelector(`input[value="${one}"]`)?.checked)) }), icon(tools[name].icon), tools[name].title);
      const made = button(editor, name, { isLong: true });
      made.tabIndex = 0;
      made.dataset.words = `${tools[name].title} ${tools[name].words} ${tools[name].about}`.toLowerCase();
      made.addEventListener('click', () => panel.hidePopover(), { capture: true });
      return made;
    };
    list.replaceChildren(...[!isChoosing && lately.length > 2 && make('section', {}, make('h3', {}, t('Lately')), make('div', { class: 'editor-tiles' }, lately.map(tile))), ...Object.entries(groups).map(([id, title]) => {
      const mine = Object.keys(tools).filter(name => tools[name].group === id && (isChoosing ? !tools[name].needs : fits(tools[name])));
      return mine.length ? make('section', {}, make('h3', {}, title), make('div', { class: 'editor-tiles' }, mine.map(tile))) : null;
    })].filter(Boolean));
    sift();
  };
  const sift = () => {
    const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
    let n = 0;
    for (const section of list.children) {
      let isEmpty = true;
      for (const one of section.querySelectorAll('[data-words]')) { one.hidden = !words.every(word => one.dataset.words.includes(word)); if (!one.hidden) { isEmpty = false; n++; } }
      section.hidden = isEmpty || (words.length > 0 && section === list.firstElementChild && section.querySelector('h3').textContent === t('Lately'));
    }
    nothing.hidden = n > 0;
  };
  const choose = make('button', { type: 'button', class: 'plain small-button', 'aria-pressed': 'false', onclick: () => { isChoosing = !isChoosing; choose.setAttribute('aria-pressed', isChoosing); usual.hidden = !isChoosing; fill(); } }, icon('settings'), t('Choose what is on the bar'));
  const usual = make('button', { type: 'button', class: 'plain small-button', hidden: true, onclick: () => { editor.putOnBar(null); fill(); } }, t('The usual ones'));
  const panel = make('div', { class: 'editor-all-panel', role: 'dialog', 'aria-label': t('All tools') }, make('div', { class: 'editor-all-top' }, search, choose, usual), list, nothing);
  search.addEventListener('input', sift);
  panel.addEventListener('keydown', event => {
    const shown = [...list.querySelectorAll('button, input')].filter(one => one.offsetParent);
    if (event.key === 'Escape') { event.stopPropagation(); panel.hidePopover(); editor.focus(); return; }
    if (event.key === 'Enter' && event.target === search) { event.preventDefault(); shown[0]?.click(); return; }
    // The arrow keys go to the nearest tool in that direction
    const by = { ArrowDown: [0, 1], ArrowUp: [0, -1], ArrowRight: [1, 0], ArrowLeft: [-1, 0] }[event.key];
    if (!by || (event.target === search && event.key !== 'ArrowDown')) return;
    event.preventDefault();
    if (event.target === search) { shown[0]?.focus(); return; }
    const from = event.target.getBoundingClientRect();
    let best = null;
    let least = Infinity;
    for (const one of shown) {
      const to = one.getBoundingClientRect();
      const [x, y] = [to.left - from.left, to.top - from.top];
      if (one === event.target || (by[0] ? Math.sign(Math.round(x)) !== by[0] || Math.abs(y) > 4 : Math.sign(Math.round(y)) !== by[1])) continue;
      const distance = by[0] ? Math.abs(x) : Math.abs(y) * 10 + Math.abs(x);
      if (distance < least) { least = distance; best = one; }
    }
    if (best) best.focus(); else if (event.key === 'ArrowUp') search.focus();
  });
  fill();
  drop(anchor?.isConnected ? anchor : editor.bar, panel, { ended: () => setTimeout(() => panel.remove()) });
  search.focus({ preventScroll: true });
}
