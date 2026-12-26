// Deletes the row with the caret, and the table with its last row.
//
//     row_delete: <table><tbody><tr><td>a[]</td><td rowspan="2">b</td></tr><tr><td>c</td></tr></tbody></table>  →  <table><tbody><tr><td>[]c</td><td>b</td></tr></tbody></table>
//     row_delete: <p>x</p><table><tbody><tr><td>a[]</td></tr></tbody></table>  →  <p>x[]</p>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import dropTable from '../Editor/dropTable.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const { map, row, table } = here;
  const line = map.lines[row];
  if (map.lines.length === 1) { dropTable(editor, table); return; }
  const seen = new Set();
  map.rows[row].forEach((one, x) => {
    if (!one || seen.has(one)) return;
    seen.add(one);
    const at = map.of(one);
    if (at.high < 2) return;
    one.rowSpan = at.high - 1;
    if (one.rowSpan === 1) one.removeAttribute('rowspan');
    if (at.row !== row) return;
    // It begins in this row and goes on below: it moves down
    const after = map.rows[row + 1].slice(x + at.wide).find(other => map.of(other).row === row + 1);
    if (after) after.before(one); else map.lines[row + 1].append(one);
  });
  const group = line.parentNode;
  line.remove();
  if (group !== table && !group.rows.length) group.remove();
  const next = map.lines[row + 1] ?? map.lines[row - 1];
  const to = next.cells[Math.min(here.column, next.cells.length - 1)];
  if (to) choose(editor, to.firstChild?.nodeType === 3 ? to.firstChild : to, 0);
});
