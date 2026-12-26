// Turns an element into another one. Its contents and its general attributes stay.
//
//     rename(paragraph, 'h2')    rename(list, 'ol.steps')
export default function rename(element, what) {
  const [name, ...classes] = what.split('.');
  const made = document.createElement(name);
  for (const { name: key, value } of element.attributes) if (['id', 'style', 'lang', 'dir', 'title'].includes(key)) made.setAttribute(key, value);
  if (classes.length) made.className = classes.join(' ');
  if (name === 'pre' && element.localName !== 'pre') {
    for (const line of element.querySelectorAll('br')) line.replaceWith('\n');
    element.normalize();
  }
  made.append(...element.childNodes);
  if (element.localName === 'pre' && name !== 'pre') {
    // Lines of a text as it was typed become lines of a paragraph
    if (made.childElementCount === 1 && made.firstElementChild.localName === 'code') made.firstElementChild.replaceWith(...made.firstElementChild.childNodes);
    const walker = document.createTreeWalker(made, NodeFilter.SHOW_TEXT);
    const nodes = [];
    while (walker.nextNode()) nodes.push(walker.currentNode);
    for (const node of nodes) for (let at; (at = node.data.lastIndexOf('\n')) >= 0;) { node.splitText(at + 1); node.deleteData(at, 1); node.after(document.createElement('br')); }
  }
  element.replaceWith(made);
  return made;
}
