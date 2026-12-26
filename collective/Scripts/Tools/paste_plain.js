// Puts in the text from the clipboard without any formatting.
import paste from './paste.js';

export default (editor, button) => paste(editor, button, 'plain');
