// Opens a file and puts its text in: web pages, Markdown, BBCode, plain text. The server knows more types and reads them.
import change from '../Editor/change.js';
import insert from '../Editor/insert.js';
import load from '../load.js';
import make from '../make.js';
import t from '../t.js';
import tell from '../tell.js';
import write from '../Editor/write.js';

export default editor => {
  const picker = make('input', { type: 'file', accept: '.html,.htm,.md,.markdown,.txt,.text,.bb,.bbcode,.csv,.tsv,text/*' });
  picker.addEventListener('change', async () => {
    const [file] = picker.files;
    if (!file) return;
    if (file.size > 3e6) { tell(t('“{name}” is too large. {most} MB are possible.', { name: file.name, most: 3 }), { bad: true }); return; }
    let text = await file.text();
    // Old files are not written in UTF-8
    if (text.includes('\ufffd')) text = new TextDecoder('windows-1252').decode(await file.arrayBuffer());
    const from = { html: 'html', htm: 'html', md: 'markdown', markdown: 'markdown', bb: 'bbcode', bbcode: 'bbcode' }[file.name.split('.').at(-1).toLowerCase()] ?? 'auto';
    const body = new FormData();
    for (const [key, value] of Object.entries({ text, from: from === 'html' ? 'pasted' : from, to: editor.mode === 'rich' ? 'html' : editor.mode })) body.append(key, value);
    const answer = await load('/part/markup', { body });
    if (answer.error) { tell(answer.error, { bad: true }); return; }
    if (editor.mode === 'rich') change(editor, () => insert(editor, answer.text)); else write(editor, answer.text);
    tell(t('“{name}” is in the text now.', { name: file.name }));
  });
  picker.click();
};
