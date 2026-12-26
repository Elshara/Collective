// Takes the formatting away from what is marked, or from the whole paragraph. Links stay.
//
//     clear: <p>a<strong>b[c<em style="color: red;">d</em></strong>]e</p>  →  <p>a<strong>b</strong>[cd]e</p>
//     clear: <p class="lead" style="text-align: center;">a <b>b[]</b></p>  →  <p>a b[]</p>
//     clear: <p>[<a href="/x"><b>b</b></a>]</p>  →  <p><a href="/x">[b]</a></p>
import around from '../Editor/around.js';
import blocks from '../Editor/blocks.js';
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import isolate from '../Editor/isolate.js';
import range from '../Editor/range.js';
import texts from '../Editor/texts.js';
import unwrap from '../Editor/unwrap.js';

const marks = 'strong, b, em, i, u, s, strike, del, ins, mark, small, big, sub, sup, code, kbd, samp, var, cite, dfn, q, font, tt, span:not([id])';

export default editor => change(editor, () => {
  const now = range(editor);
  const isPoint = now.collapsed;
  const touched = blocks(editor, now);
  const [node, at] = [now.startContainer, now.startOffset];
  if (isPoint && touched[0]) now.selectNodeContents(touched[0]);
  const nodes = texts(now);
  for (const text of nodes) for (let mark; (mark = around(editor, text, marks));) { isolate(text, mark); unwrap(mark); }
  const all = isPoint || touched.length > 1 || touched.every(one => one.textContent === now.toString());
  if (all) for (const one of touched) { one.removeAttribute('style'); one.removeAttribute('align'); if (one.matches('p, h1, h2, h3, h4, h5, h6, li')) one.removeAttribute('class'); }
  if (isPoint) { if (node.isConnected) choose(editor, node, Math.min(at, node.nodeType === 3 ? node.length : node.childNodes.length)); } else if (nodes.length) choose(editor, nodes[0], 0, nodes.at(-1));
});
