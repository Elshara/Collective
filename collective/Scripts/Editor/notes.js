// Gives the footnotes their numbers in the order in which they stand in the text, and takes away those that nobody refers to.
//
//     notes(editor)
import make from '../make.js';
import t from '../t.js';

export default function notes(editor) {
  const { page } = editor;
  const box = page.querySelector('section.notes');
  if (!box) return;
  const list = box.querySelector('ol') ?? box.appendChild(make('ol'));
  const signs = [...page.querySelectorAll('sup[id*="ref-"]')].filter(one => !box.contains(one));
  const items = new Map([...list.children].map(item => [item.id, item]));
  const kept = [];
  signs.forEach((sign, n) => {
    const link = sign.querySelector('a');
    const item = items.get(link?.getAttribute('href')?.slice(1));
    if (!item || kept.includes(item)) { if (!item) sign.remove(); return; }
    kept.push(item);
    item.next = n + 1;
  });
  kept.forEach((item, n) => {
    const sign = signs.find(one => one.querySelector('a')?.getAttribute('href') === `#${item.id}`);
    sign.dataset.to = n + 1;
  });
  for (const sign of signs) if (sign.dataset.to) { const n = sign.dataset.to; delete sign.dataset.to; const link = sign.querySelector('a'); if (sign.id !== `t-ref-${n}`) sign.id = `t-ref-${n}`; if (link.textContent !== n) link.textContent = n; link.setAttribute('href', `#t-note-${n}`); sign.contentEditable = 'false'; }
  kept.forEach((item, n) => {
    item.id = `t-note-${n + 1}`;
    let back = item.querySelector('.note-back');
    if (!back) { back = make('a', { class: 'note-back', 'aria-label': t('Back to the text') }, '↩'); item.append(' ', back); }
    back.setAttribute('href', `#t-ref-${n + 1}`);
    back.contentEditable = 'false';
  });
  if ([...list.children].some((item, n) => item !== kept[n]) || list.children.length !== kept.length) list.replaceChildren(...kept);
  if (!kept.length) box.remove(); else if (box !== page.lastElementChild && box.nextElementSibling?.textContent.trim()) page.append(box);
}
