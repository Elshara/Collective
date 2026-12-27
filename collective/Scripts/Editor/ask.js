// Opens the dialog of a tool: asks the server for its form, shows at once what comes out of it, and puts it into the text.
//
//     ask(editor, 'link')    ask(editor, 'picture', element)
import around from './around.js';
import change from './change.js';
import choose from './choose.js';
import dress from './dress.js';
import insert from './insert.js';
import load from '../load.js';
import mark from '../mark.js';
import markText from './mark.js';
import open from '../open.js';
import range from './range.js';
import t from '../t.js';
import undress from './undress.js';
import write from './write.js';

export default async function ask(editor, name, element = null, given = {}) {
  const tool = editor.tools[name];
  const isRich = editor.mode === 'rich';
  const { area } = editor;
  // A picture with a place or a caption stands in a figure, and that is what the dialog is about
  const figure = element?.parentElement?.closest('figure');
  if (figure && editor.page.contains(figure) && tool.is && figure.matches(tool.is)) element = figure;
  const now = isRich ? range(editor) : null;
  const place = isRich ? null : [area.selectionStart, area.selectionEnd];
  const about = {};
  if (element) { const copy = document.createElement('div'); copy.append(element.cloneNode(true)); about.html = undress(copy).innerHTML; } else if (isRich && !now.collapsed) {
    const copy = document.createElement('div');
    copy.append(now.cloneContents());
    about.selected = now.toString().replace(/\u200b/g, '');
    about.selected_html = undress(copy).innerHTML;
  } else if (!isRich) about.selected = area.value.slice(...place);
  const body = new FormData();
  for (const [key, value] of Object.entries({ ...about, ...given })) body.append(key, value);
  const dialog = open('', { title: tool.title, look: 'dialog-tool', ended: () => { if (!isDone) back(); } });
  let isDone = false;
  dialog.editor = editor;
  const back = () => { if (isRich) choose(editor, now); else { area.focus(); area.setSelectionRange(...place); } };
  try { dialog.fill(await load(`/part/tool/${name}`, { body, as: 'text' })); } catch (error) { if (error.html) dialog.fill(error.html); else dialog.close(); return; }
  const form = dialog.querySelector('form');
  const preview = form.querySelector('.tool-preview');
  const send = async (way, more = {}) => {
    const body = new FormData(form);
    for (const [key, value] of Object.entries({ [way]: 1, ...about, ...more })) if (key !== 'html') body.append(key, value);
    return load(form.getAttribute('action'), { body, isQuiet: way === '_show' });
  };
  let clock;
  let asked = 0;
  const show = () => {
    clearTimeout(clock);
    clock = setTimeout(async () => {
      const mine = ++asked;
      try { const { shows } = await send('_show'); if (mine === asked) { preview.innerHTML = shows ?? ''; preview.hidden = !shows; } } catch { /* the form is not complete yet */ }
    }, 350);
  };
  if (!tool.sets) { form.addEventListener('input', show); form.addEventListener('change', show); if (element || about.selected) show(); }
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (form.getAttribute('aria-busy')) return;
    form.setAttribute('aria-busy', 'true');
    let answer = null;
    try { if (form.uploads?.size) await Promise.allSettled([...form.uploads]); answer = await send('_make', isRich ? {} : { as: editor.mode }); } catch { /* load() has said what is wrong */ }
    form.removeAttribute('aria-busy');
    if (!answer) return;
    mark(form, answer.problems ?? {});
    if (answer.problems) return;
    isDone = true;
    dialog.close();
    back();
    if (!isRich) { const text = (answer.text ?? answer.html ?? '').replace('{}', about.selected ?? ''); write(editor, text); return; }
    if (answer.sets) {
      const target = element ?? around(editor, now.startContainer, tool.sets === '*' ? 'p, h1, h2, h3, h4, h5, h6, li, td, th, blockquote, aside, pre, table, ul, ol, figure, div, details, section' : tool.sets);
      if (target) change(editor, () => { for (const [key, value] of Object.entries(answer.sets)) if (value === null) target.removeAttribute(key); else target.setAttribute(key, value === true ? '' : value); });
      return;
    }
    change(editor, () => {
      if (element) {
        // The changed element takes the place of the old one
        const template = document.createElement('template');
        template.innerHTML = answer.html.replace('{}', '');
        dress(editor, template.content);
        const made = [...template.content.childNodes];
        // A paragraph around a single link is only for new ones
        if (made.length === 1 && made[0].localName === 'p' && element.localName === 'a') (element).replaceWith(...made[0].childNodes); else element.replaceWith(...made);
        editor.chosen = null;
        const last = made.at(-1);
        const after = document.createRange();
        if (last?.isConnected) { after.setStartAfter(last); after.collapse(true); choose(editor, after); }
        return;
      }
      const template = document.createElement('template');
      template.innerHTML = answer.html;
      const one = template.content.firstElementChild;
      // A link goes around what is marked, whatever it contains
      if (tool.wraps && one && !now.collapsed && one.textContent === about.selected.trim()) { const { class: look, ...has } = Object.fromEntries([...one.attributes].map(({ name: key, value }) => [key, value])); markText(editor, [one.localName, ...(look ?? '').split(' ')].filter(Boolean).join('.'), `${one.localName}[href]`, has); return; }
      insert(editor, answer.html);
    });
  });
}
