// Adds a row above.
import addRow from '../Editor/addRow.js';
import change from '../Editor/change.js';

export default editor => change(editor, () => addRow(editor, -1));
