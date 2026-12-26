// Returns the nearest element around a node, within the text, that fits a selector.
//
//     around(editor, node, 'li')
export default function around(editor, node, selector) {
  const element = node.nodeType === 1 ? node : node.parentElement;
  const found = element?.closest(selector);
  return found && found !== editor.page && editor.page.contains(found) ? found : null;
}
