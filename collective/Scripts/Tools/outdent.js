// Moves an item or a paragraph back out.
import change from '../Editor/change.js';
import higher from '../Editor/higher.js';

export default editor => change(editor, () => higher(editor));
