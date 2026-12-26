// Splits a cell: joined ones become single ones again, others are cut in two.
//
//     cell_split: <table><tbody><tr><td colspan="2">a[]</td></tr></tbody></table>  →  <table><tbody><tr><td>a[]</td><td><br></td></tr></tbody></table>
//     cell_split: <table><tbody><tr><td>a[]</td></tr><tr><td>b</td></tr></tbody></table>  →  <table><tbody><tr><td>a[]</td><td><br></td></tr><tr><td colspan="2">b</td></tr></tbody></table>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import newCell from '../Editor/newCell.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const { cell: one, column, high, map, row, wide } = here;
  if (wide > 1 || high > 1) {
    one.removeAttribute('colspan');
    one.removeAttribute('rowspan');
    for (let x = 1; x < wide; x++) one.after(newCell(one));
    for (let y = row + 1; y < row + high; y++) {
      const next = map.rows[y].slice(column + wide).find(other => map.of(other).row === y);
      for (let x = 0; x < wide; x++) if (next) next.before(newCell(one)); else map.lines[y].append(newCell(one));
    }
    return;
  }
  one.after(newCell(one));
  const seen = new Set([one]);
  for (const line of map.rows) { const other = line[column]; if (!other || seen.has(other)) continue; seen.add(other); other.colSpan += 1; }
});
