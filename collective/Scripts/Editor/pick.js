// Opens a small panel below a button to choose from: kinds of paragraphs, fonts, sizes, colours, or what a tool can put in.
//
//     pick(editor, 'colour', button, 'colour')
import button from './button.js';
import drop from '../drop.js';
import icon from '../icon.js';
import make from '../make.js';
import steps from '../steps.js';
import t from '../t.js';
import use from './use.js';

const colours = ['#000000', '#434343', '#666666', '#999999', '#cccccc', '#ffffff', '#980000', '#e03131', '#e8590c', '#f08c00', '#ffd43b', '#2f9e44', '#099268', '#0c8599', '#1971c2', '#364fc7', '#6741d9', '#9c36b5', '#c2255c', '#5c3a21', '#ffc9c9', '#ffd8a8', '#fff3bf', '#b2f2bb', '#96f2d7', '#a5d8ff', '#bac8ff', '#d0bfff', '#eebefa', '#fcc2d7'];
const recent = 'editor colours';

export default function pick(editor, name, anchor, kind) {
  const tool = editor.tools[name];
  const from = anchor?.isConnected ? anchor : caret(editor);
  const choose = value => { panel.hidePopover(); editor.focus(); use(editor, name, value); };
  const item = (title, value, look = null) => make('button', { type: 'button', style: look, onclick: () => choose(value) }, title);
  let contents;
  if (kind === 'kinds') contents = Object.keys(editor.tools).filter(one => editor.tools[one].block).map(one => { const made = button(editor, one, { isLong: true }); made.classList.add(`looks-${editor.tools[one].block.replace('.', '-')}`); made.tabIndex = 0; made.addEventListener('click', () => panel.hidePopover()); return made; });
  else if (kind === 'puts') contents = tool.puts.map(([html, title]) => item(title, html));
  else if (kind === 'colour') {
    let kept = [];
    try { kept = (localStorage.getItem(recent) ?? '').split(' ').filter(Boolean); } catch { /* private window */ }
    const take = value => { try { localStorage.setItem(recent, [...new Set([value, ...kept])].slice(0, 10).join(' ')); } catch { /* private window */ } choose(value); };
    const swatch = value => make('button', { type: 'button', class: 'swatch', style: `--swatch: ${value}`, 'aria-label': value, title: value, onclick: () => take(value) });
    const own = make('input', { type: 'color', value: kept[0] ?? '#1971c2', 'aria-label': t('Another colour') });
    contents = [make('div', { class: 'swatches' }, colours.map(swatch)), kept.length ? make('div', { class: 'swatches', role: 'group', 'aria-label': t('Lately') }, kept.map(swatch)) : null,
      make('div', { class: 'buttons' }, own, make('button', { type: 'button', onclick: () => take(own.value) }, t('Take this one')), make('button', { type: 'button', class: 'plain', onclick: () => choose('') }, t('No colour')))];
  } else {
    const look = value => (tool.style?.[0] ? `${tool.style[0]}: ${value}` : null);
    contents = [...tool.choices.map(([value, title]) => item(title, value, tool.style?.[0] === 'font-size' ? `font-size: min(${value}, 2rem)` : look(value))), make('button', { type: 'button', class: 'quiet', onclick: () => choose('') }, t('As usual'))];
  }
  const panel = make('div', { class: `menu-list editor-pick is-${kind}`, role: 'group', 'aria-label': tool.title }, contents);
  steps(panel);
  panel.addEventListener('keydown', event => { if (event.key === 'Escape') { event.stopPropagation(); panel.hidePopover(); editor.focus(); } });
  drop(from, panel, { ended: () => setTimeout(() => panel.remove()) });
  (panel.querySelector('button, input'))?.focus({ preventScroll: true });
  return panel;
}

// Where the caret is, for panels that no button has opened
export function caret(editor) {
  return { getBoundingClientRect() {
    const chosen = getSelection();
    const now = chosen.rangeCount ? chosen.getRangeAt(0) : null;
    const place = now?.getClientRects()[0];
    if (place) return place;
    const node = now?.startContainer;
    return ((node?.nodeType === 1 ? node.childNodes[now.startOffset] ?? node : node?.parentElement) ?? editor.page).getBoundingClientRect?.() ?? editor.page.getBoundingClientRect();
  } };
}
