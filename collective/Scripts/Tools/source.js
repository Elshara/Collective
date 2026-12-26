// Shows the text as HTML, and back.
import turn from '../Editor/turn.js';

export default editor => turn(editor, editor.mode === 'html' ? 'rich' : 'html');
