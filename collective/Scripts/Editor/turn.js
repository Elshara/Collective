// Changes how somebody writes: as it looks, in Markdown, in BBCode or in HTML. The text comes along.
//
//     await turn(editor, 'markdown')
import fill from './fill.js';
import load from '../load.js';
import output from './output.js';
import remember from './remember.js';
import save from './save.js';
import show from './show.js';

const formats = { rich: 'html', html: 'html', markdown: 'markdown', bbcode: 'bbcode' };

export default async function turn(editor, to, isStart = false) {
  const { area, bar, page } = editor;
  const from = isStart ? to : editor.mode;
  if (from === to && !isStart) return;
  let text = isStart ? area.value : output(editor);
  if (formats[from] !== formats[to] || to === 'html') {
    const body = new FormData();
    body.append('text', text);
    body.append('from', formats[from]);
    body.append('to', formats[to]);
    bar.setAttribute('aria-busy', 'true');
    try { ({ text } = await load('/part/markup', { body })); } catch { show(editor); return; } finally { bar.removeAttribute('aria-busy'); }
  }
  editor.mode = to;
  // HTML is easier to read with every block on a line of its own
  // What the server adds by itself does not stand in the way
  if (to === 'html') text = text.replace(/ (?:rel="nofollow ugc"|loading="lazy"|decoding="async")/g, '').replace(/(<\/(?:p|h[1-6]|ul|ol|li|dl|dt|dd|table|thead|tbody|tr|td|th|blockquote|pre|figure|figcaption|aside|section|article|details|summary|div)>|<hr[^>]*>|<(?:ul|ol|dl|table|thead|tbody|tr|figure|details)(?: [^>]*)?>)(?=<)/g, '$1\n');
  editor.box.dataset.mode = to;
  if (to === 'rich') {
    area.hidden = true;
    page.hidden = false;
    editor.room.hidden = false;
    fill(editor, text);
    remember(editor);
    save(editor, true);
  } else {
    area.value = text;
    area.hidden = false;
    editor.room.hidden = true;
    editor.chosen = null;
    editor.format.value = formats[to];
    area.spellcheck = to !== 'html';
    area.dispatchEvent(new Event('input', { bubbles: true }));
  }
  if (!isStart) editor.focus();
  show(editor);
}
