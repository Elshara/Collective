// Tells whether an element is a block, such as a paragraph, and not a part of a line.
//
//     isBlock(document.querySelector('p'))
const names = new Set('p h1 h2 h3 h4 h5 h6 pre blockquote aside section article header footer main nav div ul ol menu li dl dt dd table caption colgroup thead tbody tfoot tr td th figure figcaption details summary hr address fieldset legend center hgroup search form dialog'.split(' '));

export default function isBlock(node) {
  return node.nodeType === 1 && names.has(node.localName);
}
