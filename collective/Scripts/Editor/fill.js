// Puts a text into the editor, in the place of what is there.
//
//     fill(editor, '<p>Hello</p>')
import appear from './appear.js';
import dress from './dress.js';
import tidy from './tidy.js';

export default function fill(editor, html) {
  const template = document.createElement('template');
  template.innerHTML = /<[a-z!/]/i.test(html) ? html : html.trim().split(/\n{2,}/).map(part => `<p>${part.replace(/&(?!\w+;|#)/g, '&amp;').replace(/\n/g, '<br>')}</p>`).join('');
  dress(editor, template.content);
  editor.page.replaceChildren(template.content);
  editor.last = null;
  tidy(editor);
  appear(editor);
}
