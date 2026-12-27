// Saves the text as a file: as a web page, in Markdown, in BBCode, as plain text, or for a word processor.
import drop from '../drop.js';
import { caret } from '../Editor/pick.js';
import load from '../load.js';
import make from '../make.js';
import output from '../Editor/output.js';
import steps from '../steps.js';
import t from '../t.js';

export default (editor, button) => {
  const title = document.querySelector('[name=title]')?.value?.trim() || t('Text');
  const escape = text => text.replace(/&/g, '&amp;').replace(/</g, '&lt;');
  const read = async (to, more = {}) => {
    const body = new FormData();
    for (const [key, value] of Object.entries({ from: editor.mode === 'rich' ? 'html' : editor.mode, to, text: output(editor), ...more })) body.append(key, value);
    return (await load('/part/markup', { body })).text;
  };
  const page = async look => `<!DOCTYPE html>\n<html lang="${document.documentElement.lang}"><head><meta charset="utf-8"><title>${escape(title)}</title>${look}</head><body>\n<h1>${escape(title)}</h1>\n${await read('html')}\n</body></html>\n`;
  const kinds = {
    html: [t('Web page (HTML)'), 'html', 'text/html', () => page('<style>body{max-width:42rem;margin:2rem auto;padding:0 1rem;font:1.1rem/1.6 system-ui,sans-serif}img,video{max-width:100%;height:auto}pre{overflow:auto;background:#f4f4f4;padding:1rem}td,th{border:1px solid #ccc;padding:.4rem .7rem}table{border-collapse:collapse}</style>')],
    markdown: ['Markdown', 'md', 'text/markdown', async () => `# ${title}\n\n${await read('markdown')}\n`],
    bbcode: ['BBCode', 'txt', 'text/plain', () => read('bbcode')],
    plain: [t('Plain text'), 'txt', 'text/plain', async () => `${title}\n\n${await read('plain')}\n`],
    word: [t('For a word processor'), 'doc', 'application/msword', () => page('')],
  };
  const save = async ([, end, type, work]) => {
    const address = URL.createObjectURL(new Blob([await work()], { type: `${type};charset=utf-8` }));
    make('a', { href: address, download: `${title.replace(/[\\/:*?"<>|]+/g, ' ').slice(0, 80)}.${end}` }).click();
    setTimeout(() => URL.revokeObjectURL(address), 5000);
  };
  const panel = make('div', { class: 'menu-list editor-pick' }, Object.values(kinds).map(kind => make('button', { type: 'button', onclick: () => { panel.hidePopover(); save(kind); } }, kind[0])));
  steps(panel);
  drop(button?.isConnected ? button : caret(editor), panel, { ended: () => setTimeout(() => panel.remove()) });
  panel.firstElementChild.focus();
};
