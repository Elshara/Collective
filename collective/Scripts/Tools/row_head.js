// Makes the first row headings, or a normal row again.
//
//     row_head: <table><tbody><tr><td>a[]</td></tr><tr><td>b</td></tr></tbody></table>  →  <table><thead><tr><th scope="col">a[]</th></tr></thead><tbody><tr><td>b</td></tr></tbody></table>
//     row_head: <table><thead><tr><th scope="col">a</th></tr></thead><tbody><tr><td>b[]</td></tr></tbody></table>  →  <table><tbody><tr><td>a</td></tr><tr><td>b[]</td></tr></tbody></table>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import keep from '../Editor/keep.js';
import make from '../make.js';
import swap from '../Editor/swapCell.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const { table } = here;
  keep(editor, () => {
    const head = table.tHead;
    if (head) {
      let body = table.tBodies[0];
      if (!body) { body = make('tbody'); head.after(body); }
      for (const line of [...head.rows]) for (const one of [...line.cells]) swap(one, 'td');
      body.prepend(...head.rows);
      head.remove();
      return;
    }
    const line = table.rows[0];
    for (const one of [...line.cells]) swap(one, 'th', 'col');
    const made = make('thead', {}, line);
    (table.caption ? table.caption.after(made) : table.prepend(made));
  });
});
