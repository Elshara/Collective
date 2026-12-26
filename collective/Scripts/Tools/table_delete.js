// Deletes the whole table.
//
//     table_delete: <table><tbody><tr><td>a[]</td></tr></tbody></table><p>b</p>  →  <p>b[]</p>
import cell from '../Editor/cell.js';
import change from '../Editor/change.js';
import dropTable from '../Editor/dropTable.js';

export default editor => change(editor, () => { const here = cell(editor); if (here) dropTable(editor, here.table); });
