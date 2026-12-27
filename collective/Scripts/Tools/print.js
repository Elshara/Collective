// Prints the text without everything around it, or saves it as a PDF.
import load from '../load.js';
import make from '../make.js';
import output from '../Editor/output.js';

export default async editor => {
  const body = new FormData();
  body.append('shows', 1);
  body.append('from', editor.mode === 'rich' ? 'html' : editor.mode);
  body.append('text', output(editor));
  const { text } = await load('/part/markup', { body });
  const frame = make('iframe', { hidden: true, title: '' });
  document.body.append(frame);
  const page = frame.contentDocument;
  page.documentElement.lang = document.documentElement.lang;
  for (const sheet of document.querySelectorAll('link[rel=stylesheet]')) page.head.append(page.importNode(sheet));
  page.title = document.querySelector('[name=title]')?.value || document.title;
  page.body.className = 'is-printed';
  page.body.innerHTML = `<div class="prose">${text}</div>`;
  const pictures = [...page.images].map(one => { one.loading = 'eager'; return one.complete ? null : new Promise(resolve => { one.onload = one.onerror = resolve; }); });
  await Promise.all([page.fonts?.ready, new Promise(resolve => setTimeout(resolve, 300)), Promise.race([Promise.all(pictures), new Promise(resolve => setTimeout(resolve, 5000))])]);
  frame.contentWindow.addEventListener('afterprint', () => setTimeout(() => frame.remove(), 500));
  frame.contentWindow.focus();
  frame.contentWindow.print();
};
