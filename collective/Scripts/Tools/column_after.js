// Adds a column after this one.
import addColumn from '../Editor/addColumn.js';
import change from '../Editor/change.js';

export default editor => change(editor, () => addColumn(editor, 1));
