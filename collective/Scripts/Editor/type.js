// Understands signs while somebody types: "# " begins a heading, "- " a list, **bold** becomes bold. Undo brings the signs back.
//
//     type(' '): <p>## []</p>  →  <h2>[]<br></h2>
//     type(' '): <p>- []</p>  →  <ul><li>[]<br></li></ul>
//     type(' '): <p>[ ] []</p>  →  <ul class="checklist"><li><input type="checkbox"> []</li></ul>
//     type('*'): <p>a **b**[]</p>  →  <p>a <strong>b</strong>[]</p>
//     type('`'): <p>`b`[] c</p>  →  <p><code>b</code>[] c</p>
//     type(' '): <p>[x](/y) []</p>  →  <p><a href="/y">x</a> []</p>
//     type(' '): <p>![a rose](/a.png) []</p>  →  <p><img src="/a.png" alt="a rose"> []</p>
//     type(' '): <p>https://a.example []</p>  →  <p><a href="https://a.example">https://a.example</a> []</p>
import block from './block.js';
import blocks from './blocks.js';
import change from './change.js';
import choose from './choose.js';
import frame from './frame.js';
import isEmpty from './isEmpty.js';
import list from './list.js';
import make from '../make.js';
import range from './range.js';

const starts = [[/^(#{1,6})$/, (editor, sign) => block(editor, `h${sign.length}`)], [/^[-*+]$/, editor => list(editor, 'ul')], [/^1[.)]$/, editor => list(editor, 'ol')], [/^\[ ?\]$/, editor => list(editor, 'ul.checklist')], [/^>$/, editor => frame(editor, 'blockquote')]];
const marks = [['*', /(?<![*\\])\*\*([^\s*](?:[^*]*[^\s*])?)\*\*$/, 'strong'], ['*', /(?<![*\\\p{L}\p{N}])\*([^\s*](?:[^*]*[^\s*])?)\*$/u, 'em'], ['_', /(?<![_\\\p{L}\p{N}])__([^\s_](?:[^_]*[^\s_])?)__$/u, 'strong'], ['_', /(?<![_\\\p{L}\p{N}])_([^\s_](?:[^_]*[^\s_])?)_$/u, 'em'], ['~', /~~([^\s~](?:[^~]*[^\s~])?)~~$/, 's'], ['=', /==([^\s=](?:[^=]*[^\s=])?)==$/, 'mark'], ['`', /`([^`]+)`$/, 'code'], ['|', /\|\|([^|]+)\|\|$/, 'span.spoiler']];

export default function type(editor, key) {
  const now = range(editor);
  const { startContainer: node, startOffset: at } = now;
  if (!now.collapsed || node.nodeType !== 3 || node.parentElement.closest('pre, code, [data-keeps]')) return false;
  const text = node.data.slice(0, at);
  if (key === ' ') {
    const [line] = blocks(editor, now);
    const before = document.createRange();
    if (line) { before.setStart(line, 0); before.setEnd(node, at); }
    const sign = before.toString().replace(/\u200b/g, '').slice(0, -1);
    for (const [pattern, work] of starts) {
      if (line?.localName !== 'p' || !pattern.test(sign)) continue;
      change(editor, () => {
        before.deleteContents();
        if (isEmpty(line)) { line.replaceChildren(document.createElement('br')); choose(editor, line, 0); }
        work(editor, sign);
      });
      return true;
    }
    // A link or a picture in Markdown
    const written = text.match(/(!?)\[([^\]\n]*)\]\((https?:\/\/[^\s()]+|mailto:[^\s()]+|[/#][^\s()]*)\) $/);
    if (written && !node.parentElement.closest('a') && (written[1] || written[2])) {
      change(editor, () => {
        const old = node.splitText(written.index);
        const rest = old.splitText(written[0].length - 1);
        old.replaceWith(written[1] ? make('img', { src: written[3], alt: written[2] }) : make('a', { href: written[3] }, written[2]));
        choose(editor, rest, 1);
      });
      return true;
    }
    const address = text.match(/(?:^|[\s(])((?:https?:\/\/|www\.)[^\s<>"]+[^\s<>".,;:!?)])([.,;:!?)]*) $/);
    if (address && !node.parentElement.closest('a')) {
      change(editor, () => {
        const start = at - 1 - address[2].length - address[1].length;
        const rest = node.splitText(start);
        const end = rest.splitText(address[1].length);
        const link = make('a', { href: address[1].startsWith('www.') ? `https://${address[1]}` : address[1] });
        rest.before(link);
        link.append(rest);
        choose(editor, end, 1 + address[2].length);
      });
      return true;
    }
    return false;
  }
  for (const [sign, pattern, what] of marks) {
    const found = sign === key && text.match(pattern);
    if (!found) continue;
    change(editor, () => {
      const rest = node.splitText(at);
      const old = node.splitText(found.index);
      const [name, look] = what.split('.');
      const element = make(name, { class: look ?? null }, found[1]);
      old.replaceWith(element);
      // Whoever goes on writing writes normally
      if (!rest.data || !/^\s/.test(rest.data)) rest.data = `\u200b${rest.data}`;
      choose(editor, rest, rest.data.startsWith('\u200b') ? 1 : 0);
    });
    return true;
  }
  return false;
}
