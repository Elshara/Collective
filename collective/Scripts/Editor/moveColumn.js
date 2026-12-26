// Moves the column with the caret one place to the left or to the right.
//
//     moveColumn(-1): <table><tbody><tr><td>a</td><td>b[]</td></tr></tbody></table>  →  <table><tbody><tr><td>b[]</td><td>a</td></tr></tbody></table>
import cell from './cell.js';
import keep from './keep.js';
import t from '../t.js';
import tell from '../tell.js';

export default function moveColumn(editor, by) {
  const here = cell(editor);
  if (!here) return;
  const to = here.column + by;
  if (to < 0 || to >= here.map.wide) return;
  if (here.map.lines.some(line => [...line.cells].some(one => one.colSpan > 1 || one.rowSpan > 1))) { tell(t('This is not possible while cells are joined.'), { bad: true }); return; }
  keep(editor, () => { for (const line of here.map.lines) { const [one, other] = [line.cells[here.column], line.cells[to]]; if (!one || !other) continue; if (by < 0) other.before(one); else other.after(one); } });
}
