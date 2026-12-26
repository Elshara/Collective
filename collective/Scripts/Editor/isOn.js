// Tells whether a tool has been used on the text where the caret is: whether it is bold, a list, centred.
//
//     isOn(editor, tool, range(editor).startContainer)
import around from './around.js';
import isBlock from './isBlock.js';

export default function isOn(editor, tool, node) {
  const element = node.nodeType === 1 ? node : node.parentElement;
  if (!element || !editor.page.contains(element)) return false;
  if (tool.mark) return !!around(editor, element, [tool.mark, tool.also].filter(Boolean).join(', '));
  if (tool.list) { const list = element.closest('li')?.parentNode; return !!list && editor.page.contains(list) && list.matches(tool.list) && (tool.list.includes('.') || !list.className); }
  if (tool.block) { const line = around(editor, element, 'p, h1, h2, h3, h4, h5, h6, pre'); return line ? line.matches(tool.block) && (tool.block.includes('.') || !line.className) : tool.block === 'p'; }
  if (tool.around) return !!around(editor, element, tool.around) && (tool.around !== 'blockquote' || !around(editor, element, 'blockquote.big-quote'));
  const [property, value] = tool.style ?? tool.line ?? [];
  if (!property) return tool.is ? !!around(editor, element, tool.is) : false;
  for (let one = element; one && one !== editor.page; one = one.parentElement) {
    if (tool.line && !isBlock(one)) continue;
    const has = one.style.getPropertyValue(property);
    if (has) return value ? has === value : has;
  }
  return false;
}
