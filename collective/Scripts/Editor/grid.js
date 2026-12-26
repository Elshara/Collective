// Reads a table as a grid: which cell stands in which row and column, also when cells stretch over several of them.
//
//     const { rows, of } = grid(table);  rows[0][2]    of(cell).column
export default function grid(table) {
  const lines = [...table.rows];
  const rows = lines.map(() => []);
  const places = new Map();
  lines.forEach((line, y) => {
    let x = 0;
    for (const cell of line.cells) {
      while (rows[y][x]) x++;
      const [wide, high] = [Math.max(1, cell.colSpan), Math.max(1, Math.min(cell.rowSpan || 1, lines.length - y))];
      places.set(cell, { row: y, column: x, wide, high });
      for (let i = 0; i < high; i++) for (let j = 0; j < wide; j++) rows[y + i][x + j] = cell;
      x += wide;
    }
  });
  return { lines, rows, wide: Math.max(0, ...rows.map(row => row.length)), of: cell => places.get(cell) };
}
