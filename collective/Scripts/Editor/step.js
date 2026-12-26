// Goes back to how the text looked before, or forward again. Only what differs is replaced.
//
//     step(editor, -1)    step(editor, 1)
import { arrive } from './take.js';
import choose from './choose.js';
import remember from './remember.js';
import save from './save.js';
import show from './show.js';

export default function step(editor, by) {
  const { page, past } = editor;
  clearTimeout(editor.typing);
  if (by < 0) remember(editor);
  const state = past.states[past.at + by];
  if (!state) return false;
  past.at += by;
  past.kind = '';
  const now = [...page.childNodes];
  const html = now.map(node => node.outerHTML ?? node.data);
  let start = 0;
  while (start < Math.min(html.length, state.html.length) && html[start] === state.html[start]) start++;
  let end = 0;
  while (end < Math.min(html.length, state.html.length) - start && html[html.length - 1 - end] === state.html[state.html.length - 1 - end]) end++;
  const template = document.createElement('template');
  template.innerHTML = state.html.slice(start, state.html.length - end).join('');
  for (const node of now.slice(start, now.length - end)) node.remove();
  page.insertBefore(template.content, page.childNodes[start] ?? null);
  if (state.place) {
    const find = path => {
      let node = page;
      for (const at of path.slice(0, -1)) node = node.childNodes[at] ?? node;
      return [node, Math.min(path.at(-1), node.nodeType === 3 ? node.length : node.childNodes.length)];
    };
    const [from, to] = state.place.map(find);
    choose(editor, from[0], from[1], to[0], to[1]);
    from[0].parentElement?.scrollIntoView({ block: 'nearest' });
  }
  if (editor.arrived) arrive(editor);
  save(editor);
  show(editor);
  return true;
}
