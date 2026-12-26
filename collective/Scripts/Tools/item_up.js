// Moves this part up.
import change from '../Editor/change.js';
import shift from '../Editor/shift.js';

export default editor => change(editor, () => shift(editor, -1));
