// Changes the text so that it can be undone: remembers what was typed before, does the work, brings order and saves.
//
//     change(editor, () => mark(editor, 'strong'))
import appear from './appear.js';
import remember from './remember.js';
import save from './save.js';
import show from './show.js';
import tidy from './tidy.js';

export default function change(editor, work) {
  clearTimeout(editor.typing);
  remember(editor);
  const result = work();
  tidy(editor);
  remember(editor);
  save(editor);
  show(editor);
  appear(editor);
  return result;
}
