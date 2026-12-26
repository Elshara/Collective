// Returns a picture from Look/icons.svg.
//
//     icon('close')
const file = new URL('../Look/icons.svg', import.meta.url).pathname;

export default function icon(name) {
  const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
  const use = document.createElementNS('http://www.w3.org/2000/svg', 'use');
  svg.setAttribute('class', 'icon');
  svg.setAttribute('aria-hidden', 'true');
  use.setAttribute('href', `${file}#${name}`);
  svg.append(use);
  return svg;
}
