// Makes an element.
//
//     make('button', { type: 'button', class: 'round', onclick: close }, icon('close'))
export default function make(name, attributes = {}, ...contents) {
  const element = document.createElement(name);
  for (const [key, value] of Object.entries(attributes)) {
    if (value === null || value === undefined || value === false) continue;
    if (typeof value === 'function') element.addEventListener(key.slice(2), value);
    else if (key === 'dataset') Object.assign(element.dataset, value);
    else element.setAttribute(key, value === true ? '' : value);
  }
  element.append(...contents.flat(9).filter(one => one !== null && one !== undefined && one !== false));
  return element;
}
