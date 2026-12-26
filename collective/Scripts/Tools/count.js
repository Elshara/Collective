// Shows how long the text is, and how long it takes to read it.
import count from '../Editor/count.js';
import make from '../make.js';
import open from '../open.js';
import range from '../Editor/range.js';
import t from '../t.js';

export default editor => {
  const { area, mode, page } = editor;
  const all = count(mode === 'rich' ? page : area.value);
  const text = mode === 'rich' ? range(editor).toString() : area.value.slice(area.selectionStart, area.selectionEnd);
  const part = text.trim() ? count(text) : null;
  const number = new Intl.NumberFormat(document.documentElement.lang || 'en');
  const time = minutes => (minutes < 1 ? t('{n} seconds', { n: Math.max(1, Math.round(minutes * 60)) }) : t('{n} minutes', { n: Math.round(minutes) }));
  const rows = [[t('Words'), 'words'], [t('Characters'), 'characters'], [t('Characters without spaces'), 'letters'], [t('Sentences'), 'sentences'], [t('Paragraphs'), 'paragraphs'], [t('To read'), 'reading', time], [t('To say aloud'), 'speaking', time]];
  open(make('div', {}, make('h2', {}, t('Count')), make('table', { class: 'numbers' }, part && make('thead', {}, make('tr', {}, make('td'), make('th', { scope: 'col' }, t('Everything')), make('th', { scope: 'col' }, t('What is marked')))),
    make('tbody', {}, rows.map(([title, key, show = n => number.format(n)]) => make('tr', {}, make('th', { scope: 'row' }, title), make('td', {}, show(all[key])), part && make('td', {}, show(part[key]))))))), { ended: () => editor.focus() });
};
