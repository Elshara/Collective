// Turns a part of the page of the editor into the HTML that is kept.
//
//     undress(editor.page.cloneNode(true)).innerHTML
import isBlock from './isBlock.js';

export default function undress(part) {
  for (const object of part.querySelectorAll('[data-keeps]')) {
    const template = document.createElement('template');
    template.innerHTML = object.dataset.keeps;
    object.replaceWith(template.content);
  }
  for (const sign of part.querySelectorAll('[data-place], .editor-only')) sign.remove();
  for (const details of part.querySelectorAll('details')) { if (!details.dataset.starts) details.removeAttribute('open'); delete details.dataset.starts; }
  for (const element of part.querySelectorAll('[data-inert]')) { delete element.dataset.inert; element.setAttribute('inert', ''); }
  for (const media of part.querySelectorAll('[data-autoplay]')) { delete media.dataset.autoplay; media.setAttribute('autoplay', ''); }
  for (const element of part.querySelectorAll('[contenteditable]')) element.removeAttribute('contenteditable');
  for (const element of part.querySelectorAll('.is-chosen, .is-found')) element.classList.remove('is-chosen', 'is-found');
  const walker = document.createTreeWalker(part, NodeFilter.SHOW_TEXT);
  const nodes = [];
  while (walker.nextNode()) nodes.push(walker.currentNode);
  for (const node of nodes) {
    let text = node.data.replace(/\u200b/g, '');
    // Several spaces next to each other stay visible
    if (!node.parentElement?.closest('pre')) text = text.replace(/ {2,}/g, spaces => '\u00a0'.repeat(spaces.length - 1) + ' ').replace(/([^\s\u00a0])\u00a0(?=[^\s\u00a0])/g, (all, before) => (node.parentElement?.closest('[data-exact]') ? all : `${before}\u00a0`));
    if (text !== node.data) node.data = text;
  }
  for (const line of part.querySelectorAll('br')) { const parent = line.parentElement; if (parent && isBlock(parent) && !line.nextSibling && line.previousSibling && !(line.previousSibling.nodeType === 1 && line.previousSibling.localName === 'br')) line.remove(); }
  for (const empty of [...part.querySelectorAll('strong, b, em, i, u, s, del, ins, mark, small, sub, sup, code, kbd, samp, var, cite, dfn, q, a, span')].reverse()) if (!empty.childNodes.length && !empty.id || (!empty.textContent && !empty.childElementCount && !empty.id)) empty.remove();
  for (const element of part.querySelectorAll('[class=""], [style=""]')) { if (!element.className) element.removeAttribute('class'); if (!element.getAttribute('style')) element.removeAttribute('style'); }
  return part;
}
