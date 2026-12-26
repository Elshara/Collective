// Shows a second row of tools for what the caret is in: a table, a picture, a link, a video.
//
//     near(editor, range(editor).startContainer)
import around from './around.js';
import button from './button.js';
import change from './change.js';
import icon from '../icon.js';
import make from '../make.js';
import t from '../t.js';

export default function near(editor, node) {
  const { page, tools } = editor;
  const row = editor.near;
  const element = editor.chosen?.isConnected ? editor.chosen : (node.nodeType === 1 ? node : node.parentElement);
  let kept = null;
  const piece = element?.closest?.('[data-keeps]');
  if (piece) { const template = document.createElement('template'); template.innerHTML = piece.dataset.keeps; kept = template.content.firstElementChild; }
  const found = [];
  for (const [name, tool] of Object.entries(tools)) {
    if (!tool.is || !tool.asks || tool.needs) continue;
    if (kept ? kept.matches(tool.is) : element && element !== page && page.contains(element) && around(editor, element, tool.is)) found.push(name);
  }
  // The most exact description wins: a map is also a frame
  found.sort((a, b) => tools[b].is.length - tools[a].is.length);
  const name = kept ? found[0] : found.find(one => ['picture', 'gallery', 'video', 'sound', 'button', 'card', 'file'].includes(one)) ?? found[0];
  const more = Object.keys(tools).filter(one => tools[one].needs && !kept && element && page.contains(element) && around(editor, element, tools[one].needs));
  const box = !kept && element && around(editor, element, 'details');
  const isLine = editor.chosen?.localName === 'hr';
  const key = [name, ...more, piece ? 'piece' : '', box ? `box${box.dataset.starts}` : '', isLine].join();
  if (row.dataset.for === key) { row.what = kept ?? element; return; }
  row.dataset.for = key;
  row.hidden = !name && !more.length && !box && !isLine && !piece;
  row.what = kept ?? element;
  if (row.hidden) { row.replaceChildren(); return; }
  const does = (sign, title, work) => make('button', { type: 'button', class: 'editor-tool', 'aria-label': title, title, tabindex: '-1', onclick: work }, icon(sign));
  const target = () => (piece?.isConnected ? piece : name ? around(editor, editor.chosen ?? row.what, tools[name].is) ?? editor.chosen : editor.chosen);
  const isPicture = ['picture', 'video', 'sound'].includes(name);
  row.replaceChildren(make('div', { class: 'editor-group', role: 'group', 'aria-label': name ? tools[name].title : t('Table') }, ...[
    name && make('button', { type: 'button', class: 'editor-tool is-long', 'data-near': name, tabindex: '-1', onclick: async () => (await import('./ask.js')).default(editor, name, target()) }, icon(tools[name].icon), make('span', {}, t('Change: {what}', { what: tools[name].title }))),
    name === 'link' && does('external-link', t('Open the link'), () => window.open(around(editor, row.what, 'a').href, '_blank', 'noopener')),
    ['link', 'abbreviation', 'foreign', 'ruby'].includes(name) && does('unlink', t('Take it away, keep the text'), async () => { const { default: unwrap } = await import('./unwrap.js'); const { default: keep } = await import('./keep.js'); change(editor, () => keep(editor, () => { const one = around(editor, row.what, tools[name].is); for (const extra of one.querySelectorAll('rt, rp')) extra.remove(); unwrap(one); })); }),
    isPicture && [['left', 'align-left', t('On the left')], ['center', 'align-center', t('In the middle')], ['right', 'align-right', t('On the right')], ['wide', 'maximize-2', t('As wide as possible')]].map(([place, sign, title]) => does(sign, title, async () => (await import('./put.js')).default(editor, target(), place))),
    box && does(box.dataset.starts ? 'toggle-right' : 'toggle-left', t('Open from the beginning'), () => change(editor, () => { if (box.dataset.starts) delete box.dataset.starts; else box.dataset.starts = 'open'; row.dataset.for = ''; })),
    (piece || isPicture || isLine || name === 'gallery') && does('trash', t('Delete'), () => change(editor, () => { const one = target(); (one.closest('figure') && editor.page.contains(one.closest('figure')) ? one.closest('figure') : one).remove(); editor.chosen = null; editor.focus(); })),
  ].flat().filter(Boolean)), more.length ? make('div', { class: 'editor-group', role: 'group', 'aria-label': t('Table and list') }, more.map(one => button(editor, one))) : '');
}
