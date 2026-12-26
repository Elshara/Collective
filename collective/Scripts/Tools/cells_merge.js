// Joins the marked cells, or the cell with the caret and its neighbour on the right.
//
//     cells_merge: <table><tbody><tr><td>a[]</td><td>b</td></tr></tbody></table>  →  <table><tbody><tr><td colspan="2">a[]<br>b</td></tr></tbody></table>
//     cells_merge: <table><tbody><tr><td>[a</td><td>b</td></tr><tr><td>c</td><td>d]</td></tr></tbody></table>  →  <table><tbody><tr><td colspan="2">[a<br>b<br>c<br>d]</td></tr></tbody></table>
//     cells_merge: <table><tbody><tr><td>[a</td><td>b</td></tr><tr><td>c]</td><td>d</td></tr></tbody></table>  →  <table><tbody><tr><td rowspan="2">[a<br>c]</td><td>b</td></tr><tr><td>d</td></tr></tbody></table>
import around from '../Editor/around.js';
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import isBlock from '../Editor/isBlock.js';
import isEmpty from '../Editor/isEmpty.js';
import keep from '../Editor/keep.js';
import make from '../make.js';
import range from '../Editor/range.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const { map, table } = here;
  const end = around(editor, range(editor).endContainer, 'td, th');
  const last = end && end !== here.cell && end.closest('table') === table ? map.of(end) : null;
  let [top, left, bottom, right] = last ? [Math.min(here.row, last.row), Math.min(here.column, last.column), Math.max(here.row + here.high, last.row + last.high), Math.max(here.column + here.wide, last.column + last.wide)] : [here.row, here.column, here.row + here.high, here.column + here.wide + 1];
  if (right > map.wide) return;
  // Cells that stick out of the rectangle make it larger
  for (let isSure = false; !isSure;) {
    isSure = true;
    for (let y = top; y < bottom; y++) for (let x = left; x < right; x++) {
      const at = map.rows[y]?.[x] && map.of(map.rows[y][x]);
      if (at && (at.row < top || at.column < left || at.row + at.high > bottom || at.column + at.wide > right)) { [top, left, bottom, right] = [Math.min(top, at.row), Math.min(left, at.column), Math.max(bottom, at.row + at.high), Math.max(right, at.column + at.wide)]; isSure = false; }
    }
  }
  const all = [...new Set(map.rows.slice(top, bottom).flatMap(row => row.slice(left, right)))].filter(Boolean);
  const [first, ...others] = all;
  if (!others.length) return;
  keep(editor, () => {
    for (const other of others) {
      if (!isEmpty(other)) {
        if (first.lastChild?.localName === 'br') first.lastChild.remove();
        if (other.lastChild?.localName === 'br') other.lastChild.remove();
        if (first.childNodes.length && !isBlock(first.lastChild) && !isBlock(other.firstChild)) first.append(make('br'));
        first.append(...other.childNodes);
      }
      other.remove();
    }
    if (right - left > 1) first.colSpan = right - left;
    if (bottom - top > 1) first.rowSpan = bottom - top;
    // Rows without any cell of their own are no longer needed
    for (const line of map.lines) if (!line.cells.length) { for (const one of new Set(map.rows[map.lines.indexOf(line)])) if (one?.rowSpan > 1 && one !== first) one.rowSpan -= 1; }
  });
  if (first.rowSpan > 1) for (const line of map.lines.slice(top + 1, bottom)) if (!line.cells.length && first.colSpan >= map.wide) { line.remove(); first.rowSpan -= 1; }
  if (first.rowSpan === 1) first.removeAttribute('rowspan');
});
