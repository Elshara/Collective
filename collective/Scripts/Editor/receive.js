// Puts something from the clipboard into the text. Foreign formatting is cleaned by the server; an address becomes a link, or
// what it leads to; a table from a spreadsheet stays a table.
//
//     receive(editor, { html, text })    receive(editor, { text, way: 'plain' })
import around from './around.js';
import blocks from './blocks.js';
import change from './change.js';
import insert from './insert.js';
import isEmpty from './isEmpty.js';
import load from '../load.js';
import mark from './mark.js';
import range from './range.js';
import sendPictures from './sendPictures.js';
import { sign } from './copyOut.js';
import t from '../t.js';
import tell from '../tell.js';
import step from './step.js';
import write from './write.js';

const escape = text => text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const ask = async (address, values) => { const body = new FormData(); for (const [key, value] of Object.entries(values)) body.append(key, value); return load(address, { body, isQuiet: true }); };

export default async function receive(editor, { html = '', text = '', way = null }) {
  if (editor.mode !== 'rich') { write(editor, text); return; }
  const now = range(editor);
  const lines = () => { const parts = text.replace(/\r\n?/g, '\n').replace(/\n+$/, '').split(/\n{2,}/); return parts.length > 1 ? parts.map(part => `<p>${escape(part).replace(/\n/g, '<br>')}</p>`).join('') : escape(parts[0]).replace(/\n/g, '<br>'); };
  const put = what => change(editor, () => {
    // One paragraph goes into the line, it does not split it
    const only = what.match(/^\s*<p>((?:(?!<\/?p[ >]).)*)<\/p>\s*$/s);
    insert(editor, only ? only[1] : what);
  });
  if (around(editor, now.startContainer, 'pre')) { write(editor, text); return; }
  if (way === 'plain') { put(lines()); return; }
  const address = text.trim();
  if (!html.startsWith(sign) && /^(https?:\/\/|mailto:|magnet:)\S+$/.test(address)) {
    if (!now.collapsed && !editor.chosen) { change(editor, () => mark(editor, 'a', 'a[href]', { href: address })); return; }
    const [block] = blocks(editor);
    if (block && isEmpty(block) && block.matches('p') && editor.tools.embed) {
      try { const { html: made } = await ask('/part/tool/embed', { _make: 1, address }); if (made && !/^<p><a class="card"/.test(made)) { put(made); return; } } catch { /* it stays a link */ }
    }
    put(`<a href="${escape(address).replace(/"/g, '&quot;')}">${escape(address)}</a>`);
    return;
  }
  try {
    if (html) {
      const whole = editor.takesFiles && /src=["']data:image\//i.test(html) ? await sendPictures(editor, html) : html;
      put((await ask('/part/markup', { from: way === 'exact' || html.includes(sign) ? 'exact' : 'pasted', text: whole })).text || lines());
      return;
    }
    if (/\t.*\n.*\t/s.test(text) && editor.tools.table) { const { html: made } = await ask('/part/tool/table', { _form: 1, _make: 1, columns: 1, rows: 1, head: 1, data: text }); if (made) { put(made); return; } }
    // Signs of Markdown or BBCode in a plain text: read them, and let people take that back
    if (/^(#{1,6} \S|[-*] \S|\d+\. \S|> \S|```)|\*\*\S.*\S\*\*|\[[^\]]+\]\(\S+\)|\[(b|i|url|img|quote|code|list)[=\]]/im.test(text)) {
      const { text: made } = await ask('/part/markup', { from: 'auto', text });
      if (made && made !== lines()) { put(made); tell(t('The signs in the text have become formatting.'), { offer: [t('Keep the signs'), () => { step(editor, -1); put(lines()); }] }); return; }
    }
  } catch { /* without the server, the plain text is there */ }
  put(lines());
}
