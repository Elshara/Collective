// Deletes the column with the caret, and the table with its last column.
//
//     column_delete: <table><tbody><tr><td colspan="2">a</td></tr><tr><td>b[]</td><td>c</td></tr></tbody></table>  →  <table><tbody><tr><td>a</td></tr><tr><td>[]c</td></tr></tbody></table>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import dropTable from '../Editor/dropTable.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const { column, map, row, table } = here;
  if (map.wide < 2) { dropTable(editor, table); return; }
  const seen = new Set();
  const next = map.rows[row][column + here.wide] ?? map.rows[row][column - 1];
  for (const line of map.rows) {
    const one = line[column];
    if (!one || seen.has(one)) continue;
    seen.add(one);
    if (one.colSpan > 1) { one.colSpan -= 1; if (one.colSpan === 1) one.removeAttribute('colspan'); } else one.remove();
  }
  if (next?.isConnected) choose(editor, next.firstChild?.nodeType === 3 ? next.firstChild : next, 0);
});
