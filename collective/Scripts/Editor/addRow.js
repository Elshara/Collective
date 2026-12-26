// Adds a row to a table above or below the one with the caret.
//
//     addRow(-1): <table><tbody><tr><td>a[]</td><td>b</td></tr></tbody></table>  →  <table><tbody><tr><td>[]<br></td><td><br></td></tr><tr><td>a</td><td>b</td></tr></tbody></table>
//     addRow(1): <table><tbody><tr><td>a[]</td><td rowspan="2">b</td></tr><tr><td>c</td></tr></tbody></table>  →  <table><tbody><tr><td>a</td><td rowspan="3">b</td></tr><tr><td>[]<br></td></tr><tr><td>c</td></tr></tbody></table>
import cell from './cell.js';
import choose from './choose.js';
import make from '../make.js';
import newCell from './newCell.js';

export default function addRow(editor, by) {
  const here = cell(editor);
  if (!here) return;
  const { map, high } = here;
  const at = by < 0 ? here.row : here.row + high;
  const line = make('tr');
  const seen = new Set();
  for (let x = 0; x < map.wide; x++) {
    const [above, below] = [map.rows[at - 1]?.[x], map.rows[at]?.[x]];
    if (above && above === below) { if (!seen.has(above)) above.rowSpan += 1; seen.add(above); continue; }
    const like = (by < 0 ? below : above) ?? above ?? below;
    // Below a row of headings begin the normal rows
    line.append(newCell(like, like?.localName === 'th' && (by < 0 || like.scope === 'row' || !like.closest('thead'))));
  }
  const next = by < 0 ? map.lines[here.row] : map.lines[at - 1];
  if (by > 0 && next.parentNode.localName === 'thead') { let body = here.table.tBodies[0]; if (!body) { body = make('tbody'); here.table.append(body); } body.prepend(line); } else if (by < 0) next.before(line); else next.after(line);
  if (line.cells[0]) choose(editor, line.cells[Math.min(here.column, line.cells.length - 1)], 0);
}
