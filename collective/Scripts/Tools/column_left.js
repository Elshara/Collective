// Moves the column to the left.
import change from '../Editor/change.js';
import moveColumn from '../Editor/moveColumn.js';

export default editor => change(editor, () => moveColumn(editor, -1));
