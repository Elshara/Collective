// Moves an item or a paragraph further in.
import change from '../Editor/change.js';
import deeper from '../Editor/deeper.js';

export default editor => change(editor, () => deeper(editor));
