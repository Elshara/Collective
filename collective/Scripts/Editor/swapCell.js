// Turns a cell into a heading, or into a normal one. Everything else about it stays.
//
//     swapCell(cell, 'th', 'col')
export default function swapCell(cell, name, scope = null) {
  const made = document.createElement(name);
  for (const { name: key, value } of cell.attributes) if (key !== 'scope') made.setAttribute(key, value);
  if (scope) made.setAttribute('scope', scope);
  made.append(...cell.childNodes);
  cell.replaceWith(made);
  return made;
}
