// Puts a picture or a video on the left, on the right, in the middle, or makes it as wide as possible.
//
//     put(editor, picture, 'left')
import around from './around.js';
import change from './change.js';
import make from '../make.js';

export default function put(editor, element, place) {
  if (!element) return;
  change(editor, () => {
    let figure = element.localName === 'figure' ? element : around(editor, element, 'figure');
    if (!figure) {
      const line = around(editor, element, 'p');
      figure = make('figure');
      element.replaceWith(figure);
      figure.append(element);
      // A picture in a line gets a place of its own
      if (line) { line.after(figure); if (!line.textContent.trim() && !line.childElementCount) line.remove(); }
    }
    const isThere = figure.classList.contains(`align-${place}`);
    figure.classList.remove('align-left', 'align-right', 'align-center', 'align-wide');
    if (!isThere) figure.classList.add(`align-${place}`);
    if (!figure.className) figure.removeAttribute('class');
    editor.chosen = figure.querySelector('img, video, audio') ?? figure;
  });
}
