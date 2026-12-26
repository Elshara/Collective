// Moves the column to the right.
import change from '../Editor/change.js';
import moveColumn from '../Editor/moveColumn.js';

export default editor => change(editor, () => moveColumn(editor, 1));
