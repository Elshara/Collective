// Makes the first column headings, or a normal column again.
//
//     column_head: <table><tbody><tr><td>a[]</td><td>b</td></tr></tbody></table>  →  <table><tbody><tr><th scope="row">a[]</th><td>b</td></tr></tbody></table>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import keep from '../Editor/keep.js';
import swap from '../Editor/swapCell.js';

export default editor => change(editor, () => {
  const here = cell(editor);
  if (!here) return;
  const all = [...new Set(here.map.rows.map(row => row[0]))].filter(one => one && !one.closest('thead'));
  const isHead = all.every(one => one.localName === 'th');
  keep(editor, () => { for (const one of all) if ((one.localName === 'th') === isHead) swap(one, isHead ? 'td' : 'th', isHead ? null : 'row'); });
});
