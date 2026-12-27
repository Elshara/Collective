// Shows the text as others will see it: on a computer, on a tablet, on a phone.
import icon from '../icon.js';
import load from '../load.js';
import make from '../make.js';
import open from '../open.js';
import output from '../Editor/output.js';
import t from '../t.js';
import wake from '../wake.js';

export default async editor => {
  const body = new FormData();
  body.append('shows', 1);
  body.append('from', editor.mode === 'rich' ? 'html' : editor.mode);
  body.append('text', output(editor));
  const { text } = await load('/part/markup', { body });
  const page = make('div', { class: 'prose editor-preview' });
  page.innerHTML = text || `<p class="quiet">${t('There is nothing here yet.')}</p>`;
  const widths = [['monitor', t('On a computer'), ''], ['tablet', t('On a tablet'), '48rem'], ['smartphone', t('On a phone'), '24rem']];
  const buttons = widths.map(([sign, title, width], n) => make('button', { type: 'button', class: 'round plain', 'aria-label': title, title, 'aria-pressed': n ? 'false' : 'true', onclick: event => { page.style.maxInlineSize = width; for (const one of buttons) one.setAttribute('aria-pressed', one === event.currentTarget ? 'true' : 'false'); } }, icon(sign)));
  open(make('div', {}, make('div', { class: 'editor-preview-top' }, make('h2', {}, t('Preview')), make('div', { class: 'editor-group' }, buttons)), page), { look: 'dialog-wide', ended: () => editor.focus() });
  wake(page);
};
