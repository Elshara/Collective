// Sorts the rows by the column with the caret; again: the other way round. Numbers are sorted as numbers.
//
//     table_sort: <table><tbody><tr><td>b10[]</td></tr><tr><td>b9</td></tr></tbody></table>  →  <table><tbody><tr><td>b9</td></tr><tr><td>b10[]</td></tr></tbody></table>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import keep from '../Editor/keep.js';
import t from '../t.js';
import tell from '../tell.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const lines = here.map.lines.filter(line => line.parentNode.localName !== 'thead' && line.parentNode.localName !== 'tfoot');
  if (lines.some(line => [...line.cells].some(one => one.rowSpan > 1))) { tell(t('This is not possible while cells are joined.'), { bad: true }); return; }
  const text = line => here.map.rows[here.map.lines.indexOf(line)][here.column]?.textContent.trim() ?? '';
  const number = line => { const found = text(line).replace(/\s|\u00a0/g, ''); return /^[-+−]?[\d.,]+\s*[%€$£¥]?$/.test(found) ? parseFloat(found.replace('−', '-').replace(/[^\d.,-]/g, '').replace(/,(?=\d{3}\b)/g, '').replace(',', '.')) : NaN; };
  const isNumeric = lines.every(line => text(line) === '' || !Number.isNaN(number(line)));
  const order = new Intl.Collator(document.documentElement.lang || 'en', { numeric: true, sensitivity: 'base' });
  const sorted = [...lines].sort((a, b) => (isNumeric ? (number(a) || 0) - (number(b) || 0) : order.compare(text(a), text(b))));
  if (sorted.every((line, n) => line === lines[n])) sorted.reverse();
  keep(editor, () => { const body = lines[0]?.parentNode; body?.append(...sorted); });
});
