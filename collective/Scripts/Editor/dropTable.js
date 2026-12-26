// Takes a table away and puts the caret next to where it was.
//
//     dropTable(editor, table)
import blocks from './blocks.js';
import choose from './choose.js';
import make from '../make.js';

export default function dropTable(editor, table) {
  const place = table.closest('figure') && editor.page.contains(table.closest('figure')) ? table.closest('figure') : table;
  let next = place.previousElementSibling ?? place.nextElementSibling;
  if (!next) { next = make('p', {}, make('br')); place.after(next); }
  place.remove();
  const end = document.createRange();
  end.selectNodeContents(next);
  end.collapse(false);
  const line = blocks(editor, end).at(-1) ?? next;
  end.selectNodeContents(line);
  end.collapse(false);
  if (line.lastChild?.nodeType === 3) choose(editor, line.lastChild, line.lastChild.length); else choose(editor, end);
}
