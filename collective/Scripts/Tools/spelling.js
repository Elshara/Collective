// Lets the browser mark words that it does not know, or stops it.
import t from '../t.js';

export default (editor, button) => {
  const is = !editor.page.spellcheck;
  for (const one of [editor.page, editor.area]) one.spellcheck = is;
  button?.setAttribute('aria-pressed', is);
  editor.focus();
  editor.line.say(is ? t('Your browser checks the spelling.') : t('Your browser does not check the spelling.'));
};
