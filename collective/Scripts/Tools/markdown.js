// Goes on writing in Markdown, and back.
import turn from '../Editor/turn.js';

export default editor => turn(editor, editor.mode === 'markdown' ? 'rich' : 'markdown');
