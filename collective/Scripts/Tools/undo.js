// Takes back the last change.
import step from '../Editor/step.js';

export default editor => { if (editor.mode === 'rich') step(editor, -1); else { editor.area.focus(); document.execCommand('undo'); } };
