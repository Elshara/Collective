// Suggests while somebody types: people after "@", tags after "#", emoji after ":", tools after "/" at the beginning of a line.
//
//     names(editor)
import { caret } from './pick.js';
import change from './change.js';
import choose from './choose.js';
import load from '../load.js';
import offer from './offer.js';
import range from './range.js';
import use from './use.js';
import write from './write.js';

const pattern = /(^|[\s(\u200b"'“‘/])([@#:/])([\p{L}\p{N}_.+-]*)$/u;

export default function names(editor) {
  const { area, page, tools } = editor;
  let begun = null;
  let asked = 0;
  let clock;
  const before = () => {
    if (editor.mode !== 'rich') return area.value.slice(Math.max(0, area.selectionStart - 60), area.selectionStart);
    const { startContainer: node, startOffset: at, collapsed } = range(editor);
    return collapsed && node.nodeType === 3 && !node.parentElement.closest('pre, code, a') ? node.data.slice(Math.max(0, at - 60), at) : '';
  };
  // Takes away what has been typed and puts something else there
  const replace = (length, text) => {
    if (editor.mode !== 'rich') { area.setSelectionRange(area.selectionStart - length, area.selectionStart); write(editor, text); return; }
    change(editor, () => {
      const { startContainer: node, startOffset: at } = range(editor);
      node.replaceData(at - length, length, text);
      if (!node.data) { const parent = node.parentElement; if (!parent.textContent && !parent.querySelector('br')) parent.append(document.createElement('br')); }
      choose(editor, node, at - length + text.length);
    });
  };
  const list = offer(editor, one => {
    const length = begun.length;
    if (one.tool) { replace(length, ''); use(editor, one.tool); return; }
    replace(length, one.puts);
  });
  const find = async (sign, words) => {
    if (sign === '@') return (await load(`/api/suggest/people?words=${encodeURIComponent(words)}`, { isQuiet: true })).map(one => ({ ...one, puts: `${one.id} ` }));
    if (sign === '#') return (await load(`/api/suggest/tags?words=${encodeURIComponent(words)}`, { isQuiet: true })).map(one => ({ ...one, title: `#${one.title}`, icon: null, puts: `#${one.title.replace(/\s+/g, '_')} ` }));
    if (sign === ':') return (await import('./emoji.js')).default(words, 8).map(one => ({ sign: one.sign, title: `:${one.names[0]}:`, about: one.about, puts: one.sign }));
    const wanted = words.toLowerCase();
    const isRich = editor.mode === 'rich';
    return Object.keys(tools).filter(name => (isRich ? !tools[name].needs : tools[name].signs || tools[name].asks || tools[name].everywhere) && `${tools[name].title} ${tools[name].words}`.toLowerCase().split(/\s+/).some(word => word.startsWith(wanted)))
      .sort((a, b) => tools[b].title.toLowerCase().startsWith(wanted) - tools[a].title.toLowerCase().startsWith(wanted) || tools[a].bar - tools[b].bar).slice(0, 9).map(name => ({ tool: name, title: tools[name].title, about: tools[name].about, icon: tools[name].icon }));
  };
  const look = () => {
    clearTimeout(clock);
    clock = setTimeout(async () => {
      const text = before();
      const found = text.match(pattern);
      const mine = ++asked;
      const isTool = found?.[2] === '/' && (found.index === 0 && found[1] === '' || /(^|\s)\/[^/]*$/.test(text));
      if (!found || (found[2] === '/' && !isTool) || (found[2] === ':' && found[3].length < 2) || (['@', '#'].includes(found[2]) && !found[3])) { list.close(); return; }
      begun = found[2] + found[3];
      let rows = [];
      try { rows = await find(found[2], found[3]); } catch { /* no suggestions, then */ }
      if (mine === asked) list.show(rows, editor.mode === 'rich' ? caret(editor) : area);
    }, 90);
  };
  for (const field of [page, area]) field.addEventListener('input', event => { if (/^(insert|delete)/.test(event.inputType ?? '')) look(); });
}
