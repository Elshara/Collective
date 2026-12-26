// Marks the whole text.
import choose from '../Editor/choose.js';

export default editor => { if (editor.mode !== 'rich') { editor.area.focus(); editor.area.select(); return; } const all = document.createRange(); all.selectNodeContents(editor.page); choose(editor, all); };
