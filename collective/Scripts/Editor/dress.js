// Prepares HTML for the editor: what lives its own life (frames, programs, formulas, drawings) becomes one piece that can be
// moved, changed and deleted as a whole; spaces between the lines of the source go away.
//
//     dress(editor, template.content)
import icon from '../icon.js';
import isBlock from './isBlock.js';
import make from '../make.js';
import t from '../t.js';

const signs = { iframe: 'globe', program: 'play', style: 'paintbrush', svg: 'shapes', math: 'sum' };

export default function dress(editor, part) {
  for (const live of part.querySelectorAll('script, link, meta, base')) live.remove();
  for (const node of [...part.querySelectorAll('iframe, style, math, svg')]) {
    if (node.closest('[data-keeps]') || node.parentElement?.closest('svg, math')) continue;
    const name = node.localName;
    const kind = node.classList.contains('program') ? 'program' : name;
    const isInLine = (name === 'math' && node.getAttribute('display') !== 'block') || (name === 'svg' && node.parentElement && !node.parentElement.matches('figure, div') && node.parentNode !== part && isBlock(node.parentElement) && node.parentElement.textContent.trim() !== '');
    const title = node.getAttribute('title') || node.getAttribute('aria-label') || { iframe: t('Frame'), program: t('Program'), style: t('Rules for the look'), svg: t('Drawing'), math: t('Formula') }[kind];
    const inside = make('span', { class: 'object-look' });
    if (name === 'math' || name === 'svg') inside.append(node.cloneNode(true));
    else inside.append(icon(signs[kind]), make('b', {}, title), name === 'iframe' && node.getAttribute('src') ? make('small', {}, new URL(node.getAttribute('src'), location).host) : '');
    node.replaceWith(make(isInLine ? 'span' : 'div', { class: `object object-${kind}`, contenteditable: 'false', 'data-keeps': node.outerHTML, role: 'img', 'aria-label': title, 'data-waits': name === 'iframe' || name === 'style' }, inside));
  }
  for (const details of part.querySelectorAll('details')) { if (details.open) details.dataset.starts = 'open'; details.open = true; }
  for (const element of part.querySelectorAll('[inert]')) { element.removeAttribute('inert'); element.dataset.inert = ''; }
  for (const media of part.querySelectorAll('video[autoplay]')) { media.removeAttribute('autoplay'); media.dataset.autoplay = ''; }
  for (const box of part.querySelectorAll('input[type=checkbox]')) box.disabled = false;
  for (const bar of part.querySelectorAll('progress, meter')) bar.contentEditable = 'false';
  // Spaces: a browser shows several as one; here every space counts, because people type them
  const walker = document.createTreeWalker(part, NodeFilter.SHOW_TEXT);
  const nodes = [];
  while (walker.nextNode()) nodes.push(walker.currentNode);
  for (const node of nodes) {
    if (node.parentElement?.closest('pre, [data-keeps], textarea')) continue;
    const parent = node.parentNode;
    const isRoom = parent === part || isBlock(parent);
    const isEdge = other => !other || (other.nodeType === 1 && (isBlock(other) || other.localName === 'br'));
    let text = node.data.replace(/[ \t\r\n\f]+/g, ' ');
    if (isRoom && isEdge(node.previousSibling)) text = text.replace(/^ /, '');
    if (isRoom && isEdge(node.nextSibling)) text = text.replace(/ $/, '');
    if (text === '' || (text === ' ' && parent.nodeType === 1 && parent.matches('ul, ol, menu, dl, table, thead, tbody, tfoot, tr, colgroup'))) node.remove(); else if (text !== node.data) node.data = text;
  }
  // The last line break of a paragraph shows nothing
  for (const line of part.querySelectorAll('p, li, h1, h2, h3, h4, h5, h6, td, th, dt, dd, summary, figcaption, caption')) if (!line.childNodes.length) line.append(make('br'));
}
