// Begins a new paragraph, item or line, whatever belongs there.
//
//     enter(): <p>ab[]cd</p>  →  <p>ab</p><p>[]cd</p>
//     enter(): <h2>ab[]</h2>  →  <h2>ab</h2><p>[]<br></p>
//     enter(): <ul><li>ab[]</li></ul>  →  <ul><li>ab</li><li>[]<br></li></ul>
//     enter(): <ul><li>ab</li><li>[]<br></li></ul>  →  <ul><li>ab</li></ul><p>[]<br></p>
//     enter(): <blockquote><p>a</p><p>[]<br></p></blockquote>  →  <blockquote><p>a</p></blockquote><p>[]<br></p>
//     enter(): <pre>ab[]</pre>  →  <pre>ab\n[]\n</pre>
//     enter(): <pre>ab\n[]\n</pre>  →  <pre>ab</pre><p>[]<br></p>
//     enter(): <details open=""><summary>a[]b</summary><p>c</p></details>  →  <details open=""><summary>a</summary><p>[]b</p><p>c</p></details>
//     enter(): <ul class="checklist"><li><input type="checkbox" checked=""> a[]</li></ul>  →  <ul class="checklist"><li><input type="checkbox" checked=""> a</li><li><input type="checkbox"> []</li></ul>
//     enter(): <p>---[]</p>  →  <hr><p>[]<br></p>
//     enter(): <dl><dt>a[]</dt></dl>  →  <dl><dt>a</dt><dd>[]<br></dd></dl>
import around from './around.js';
import blocks from './blocks.js';
import choose from './choose.js';
import erase from './erase.js';
import higher from './higher.js';
import isAtEdge from './isAtEdge.js';
import isBlock from './isBlock.js';
import isEmpty from './isEmpty.js';
import make from '../make.js';
import range from './range.js';
import splitAt from './splitAt.js';

const frames = 'blockquote, aside, section, article, details, div, figure, td, th';

export default function enter(editor) {
  let now = range(editor);
  if (!now.collapsed) { erase(editor, now); now = range(editor); }
  const node = now.startContainer;
  const line = () => make('p', {}, make('br'));
  const rest = (block, text = '') => { const made = splitAt(block, now); if (isEmpty(block) && !block.querySelector('br')) block.append(make('br')); const next = make('p', {}, text); next.append(...made.childNodes); made.remove(); if (isEmpty(next)) next.replaceChildren(make('br')); return next; };
  const go = to => choose(editor, to.firstChild?.nodeType === 3 ? to.firstChild : to, 0);
  if (editor.chosen?.isConnected && editor.chosen.matches('hr, img, video, audio, [data-keeps]')) { const next = line(); (around(editor, editor.chosen, 'figure') ?? editor.chosen).after(next); go(next); return; }
  const pre = around(editor, node, 'pre');
  if (pre) {
    const before = document.createRange();
    before.selectNodeContents(pre);
    before.setEnd(now.startContainer, now.startOffset);
    const [head, tail] = [before.toString(), pre.textContent.slice(before.toString().length)];
    if (head.endsWith('\n') && !tail.trim()) {
      // Two empty lines at the end: the code is finished
      const inside = pre.querySelector('code') ?? pre;
      if (!inside.childElementCount) inside.textContent = head.replace(/\n+$/, '');
      const next = line();
      pre.after(next);
      go(next);
      return;
    }
    const text = document.createTextNode(tail === '' ? '\n\n' : '\n');
    now.insertNode(text);
    choose(editor, text, 1);
    return;
  }
  const title = around(editor, node, 'summary, figcaption, caption, legend');
  if (title) {
    if (title.localName === 'caption') { const cell = title.parentNode.querySelector('td, th'); if (cell) go(cell); return; }
    const next = rest(title);
    if (title.localName === 'figcaption') title.closest('figure').after(next); else title.after(next);
    go(next);
    return;
  }
  const [block] = blocks(editor, now);
  if (!block) { const next = line(); editor.page.append(next); go(next); return; }
  const text = block.textContent.replace(/\u200b/g, '');
  // Signs that people know from Markdown
  if (block.localName === 'p' && /^(-{3,}|\*{3,}|_{3,})$/.test(text)) { const [rule, next] = [make('hr'), line()]; block.replaceWith(rule, next); go(next); return; }
  const code = block.localName === 'p' && text.match(/^```([\w+#-]*)$/);
  if (code) { const inside = make('code', { class: code[1] ? `language-${code[1].toLowerCase()}` : null }, '\n'); block.replaceWith(make('pre', {}, inside)); choose(editor, inside.firstChild, 0); return; }
  const item = around(editor, block, 'li');
  if (item && (block === item || block.parentNode === item)) {
    const words = item.cloneNode(true);
    for (const inner of words.querySelectorAll('ul, ol, input')) inner.remove();
    if (isEmpty(words) && !item.querySelector('ul, ol')) { higher(editor); return; }
    const next = splitAt(item, now);
    next.removeAttribute('value');
    const isTicked = item.parentNode.matches('.checklist');
    if (isTicked) { next.querySelector(':scope > input')?.remove(); next.prepend(make('input', { type: 'checkbox' }), ' '); }
    for (const one of [item, next]) { const inner = one.querySelector('p') ?? one; if (isEmpty(inner) && !inner.querySelector('br') && !(isTicked && inner === one)) { const list = inner.querySelector('ul, ol'); if (list) list.before(make('br')); else inner.append(make('br')); } }
    if (isTicked) { const space = [...next.childNodes].find(one => one.nodeType === 3); choose(editor, space, 1); } else go(next.querySelector('p') ?? next);
    return;
  }
  if (block.matches('dt, dd')) {
    if (isEmpty(block)) { const next = line(); block.closest('dl').after(next); block.remove(); go(next); return; }
    const next = splitAt(block, now);
    const other = make(block.localName === 'dt' ? 'dd' : 'dt', {}, ...next.childNodes);
    if (isEmpty(other)) other.replaceChildren(make('br'));
    next.replaceWith(other);
    go(other);
    return;
  }
  if (block.matches(frames)) {
    // The text stands directly in a cell or a box: it becomes the first paragraph
    const first = make('p');
    const inline = [...block.childNodes].filter(one => !isBlock(one));
    if (inline.length) { inline[0].before(first); first.append(...inline); } else block.append(first);
    now = range(editor);
    if (!first.contains(now.startContainer)) { now.selectNodeContents(first); now.collapse(false); }
    const next = splitAt(first, now);
    for (const one of [first, next]) if (isEmpty(one)) one.replaceChildren(make('br'));
    go(next);
    return;
  }
  const frame = block.parentNode;
  if (frame !== editor.page && isEmpty(block) && frame.matches('blockquote, aside, details, section, article, div') && !block.nextElementSibling && block.previousElementSibling) {
    // An empty line at the end leaves the box
    frame.after(block);
    go(block);
    return;
  }
  const isAtEnd = isAtEdge(block, now, 'end');
  const next = splitAt(block, now);
  if (isEmpty(block)) block.replaceChildren(make('br'));
  if (isAtEnd || isEmpty(next)) {
    const fresh = make('p', { style: next.localName === 'p' ? next.getAttribute('style') : null, dir: next.getAttribute('dir') }, make('br'));
    next.replaceWith(fresh);
    go(fresh);
  } else go(next);
}
