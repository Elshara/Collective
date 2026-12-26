// Returns the cell in which the caret is, its table, and where it stands.
//
//     const { table, row, column } = cell(editor) ?? {}
import around from './around.js';
import grid from './grid.js';
import range from './range.js';

export default function cell(editor) {
  const one = around(editor, range(editor).startContainer, 'td, th');
  const table = one?.closest('table');
  if (!table) return null;
  const map = grid(table);
  return { cell: one, table, map, ...map.of(one) };
}
