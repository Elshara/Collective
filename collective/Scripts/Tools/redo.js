// Brings back what has been taken back.
import step from '../Editor/step.js';

export default editor => { if (editor.mode === 'rich') step(editor, 1); else { editor.area.focus(); document.execCommand('redo'); } };
