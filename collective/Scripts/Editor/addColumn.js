// Adds a column to a table before or after the one with the caret.
//
//     addColumn(1): <table><thead><tr><th scope="col">a</th></tr></thead><tbody><tr><td>b[]</td></tr></tbody></table>  →  <table><thead><tr><th scope="col">a</th><th scope="col"><br></th></tr></thead><tbody><tr><td>b</td><td>[]<br></td></tr></tbody></table>
//     addColumn(-1): <table><tbody><tr><td colspan="2">a</td></tr><tr><td>b</td><td>c[]</td></tr></tbody></table>  →  <table><tbody><tr><td colspan="3">a</td></tr><tr><td>b</td><td>[]<br></td><td>c</td></tr></tbody></table>
import cell from './cell.js';
import choose from './choose.js';
import newCell from './newCell.js';

export default function addColumn(editor, by) {
  const here = cell(editor);
  if (!here) return;
  const { map } = here;
  const at = by < 0 ? here.column : here.column + here.wide;
  const seen = new Set();
  let first = null;
  map.lines.forEach((line, y) => {
    const [before, after] = [map.rows[y][at - 1], map.rows[y][at]];
    if (before && before === after) { if (!seen.has(before)) before.colSpan += 1; seen.add(before); return; }
    const like = before ?? after;
    const made = newCell(like, like?.localName === 'th' && like.scope !== 'row');
    // The next cell that begins in this very row marks the place
    let next = null;
    for (let x = at; x < map.wide && !next; x++) if (map.rows[y][x] && map.of(map.rows[y][x]).row === y) next = map.rows[y][x];
    if (next) next.before(made); else line.append(made);
    if (y === here.row) first = made;
  });
  if (first) choose(editor, first, 0);
}
