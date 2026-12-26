// Returns the text of the editor as HTML, or as it is written in the text box when somebody writes in Markdown and the like.
//
//     output(editor)
import undress from './undress.js';

export default function output(editor) {
  if (editor.mode !== 'rich') return editor.area.value;
  const part = undress(editor.page.cloneNode(true));
  while (part.lastElementChild?.localName === 'p' && !part.lastElementChild.textContent.trim() && !part.lastElementChild.querySelector(':not(br)')) part.lastElementChild.remove();
  return part.innerHTML;
}
