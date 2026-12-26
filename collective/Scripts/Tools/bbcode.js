// Goes on writing in BBCode, and back.
import turn from '../Editor/turn.js';

export default editor => turn(editor, editor.mode === 'bbcode' ? 'rich' : 'bbcode');
