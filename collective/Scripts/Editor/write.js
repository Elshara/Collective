// Writes something where the caret is, in the place of what is marked. In the text box it uses the way of the browser, so that
// it can be undone there.
//
//     write(editor, '→')
import change from './change.js';
import choose from './choose.js';
import erase from './erase.js';
import range from './range.js';

export default function write(editor, text) {
  const { area } = editor;
  if (editor.mode !== 'rich') {
    area.focus();
    if (!document.execCommand('insertText', false, text)) { area.setRangeText(text, area.selectionStart, area.selectionEnd, 'end'); area.dispatchEvent(new Event('input', { bubbles: true })); }
    return;
  }
  change(editor, () => {
    erase(editor);
    const now = range(editor);
    const node = document.createTextNode(text);
    now.insertNode(node);
    if (node.nextSibling?.localName === 'br' && !node.nextSibling.nextSibling) node.nextSibling.remove();
    choose(editor, node, node.length);
  });
}

// Puts the signs of Markdown, BBCode or HTML around what is marked in the text box
write.signs = (editor, tool, value) => {
  const { area, mode } = editor;
  const marked = area.value.slice(area.selectionStart, area.selectionEnd);
  let signs = value !== null && tool.puts ? value : tool.signs?.[mode] ?? '';
  if (value !== null && !tool.puts) signs = signs.replaceAll('{value}', value);
  if (!signs) return;
  const isLines = /^(> |- |\d+\. |#+ )/.test(signs) && marked.includes('\n');
  const [before, after = ''] = signs.split('{}');
  const text = isLines ? marked.split('\n').map(line => `${before.split('\n').at(-1)}${line}`).join('\n') : before + marked + after;
  const start = area.selectionStart;
  // The same tool again takes its signs away
  if (marked && before && area.value.slice(start - before.length, start) === before && area.value.slice(area.selectionEnd, area.selectionEnd + after.length) === after) {
    area.setSelectionRange(start - before.length, area.selectionEnd + after.length);
    write(editor, marked);
    area.setSelectionRange(start - before.length, start - before.length + marked.length);
    return;
  }
  write(editor, text);
  if (!isLines) area.setSelectionRange(start + before.length, start + before.length + marked.length);
};
