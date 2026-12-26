// Makes the bar with the tools. A small editor shows few, others the usual ones; "All tools" has everything, and there people
// choose what is on their own bar.
//
//     box.prepend(toolbar(editor))
import button from './button.js';
import icon from '../icon.js';
import make from '../make.js';
import t from '../t.js';

export default function toolbar(editor) {
  const { groups, size, tools } = editor;
  const bar = make('div', { class: 'editor-bar', role: 'toolbar', 'aria-label': t('Tools'), 'aria-controls': editor.id });
  const usual = () => Object.keys(tools).filter(name => tools[name].bar <= (size === 'small' ? 1 : 2));
  const own = `editor bar ${size === 'small' ? 'small' : 'usual'}`;
  editor.onBar = () => { try { const kept = localStorage.getItem(own); return kept ? kept.split(' ').filter(name => tools[name]) : usual(); } catch { return usual(); } };
  editor.putOnBar = names => { try { if (names) localStorage.setItem(own, names.join(' ')); else localStorage.removeItem(own); } catch { /* private window */ } fill(); };
  const row = make('div', { class: 'editor-tools' });
  const near = make('div', { class: 'editor-near', hidden: true });
  const fill = () => {
    const names = editor.onBar();
    const kind = size === 'small' ? null : make('button', { type: 'button', class: 'editor-kind', 'aria-haspopup': 'true', tabindex: '-1', title: t('Kind of paragraph'), onclick: async event => { const from = event.currentTarget; (await import('./pick.js')).default(editor, 'paragraph', from, 'kinds'); } }, make('span', {}, tools.paragraph?.title ?? ''), icon('chevron-down'));
    row.replaceChildren(...[kind && make('div', { class: 'editor-group' }, kind), ...Object.entries(groups).map(([id, title]) => {
      const mine = names.filter(name => tools[name].group === id && !tools[name].needs);
      return mine.length ? make('div', { class: 'editor-group', role: 'group', 'aria-label': title }, mine.map(name => button(editor, name))) : null;
    }), make('div', { class: 'editor-group' }, make('button', { type: 'button', class: 'editor-tool editor-all', 'aria-haspopup': 'dialog', 'aria-label': t('All tools'), title: t('All tools'), tabindex: '-1', onclick: async event => { const from = event.currentTarget; (await import('./all.js')).default(editor, from); } }, icon('more')))].filter(Boolean));
    row.querySelector('button').tabIndex = 0;
  };
  fill();
  bar.append(row, near);
  editor.near = near;
  // What is marked stays marked while somebody uses a tool with the mouse
  bar.addEventListener('pointerdown', event => { if (event.target.closest('button') && event.pointerType !== 'touch') event.preventDefault(); });
  bar.addEventListener('mousedown', event => { if (event.target.closest('button')) event.preventDefault(); });
  // One stop for the Tab key; the arrow keys go through the tools
  bar.addEventListener('keydown', event => {
    if (event.target.matches('input, select')) return;
    const all = [...bar.querySelectorAll('button:not(:disabled)')].filter(one => one.offsetParent);
    const at = all.indexOf(document.activeElement);
    if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); editor.focus(); return; }
    const isTurned = document.documentElement.dir === 'rtl';
    const to = { ArrowRight: at + (isTurned ? -1 : 1), ArrowLeft: at + (isTurned ? 1 : -1), Home: 0, End: all.length - 1 }[event.key];
    if (to === undefined) return;
    event.preventDefault();
    for (const one of all) one.tabIndex = -1;
    const next = all[(to + all.length) % all.length];
    next.tabIndex = 0;
    next.focus();
  });
  return bar;
}
