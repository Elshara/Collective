// Uses a tool, however it works: it puts something around the text, asks for something first, or has a script of its own.
//
//     use(editor, 'bold')    use(editor, 'colour', '#c00')    use(editor, 'line', '<hr>')
import around from './around.js';
import block from './block.js';
import blocks from './blocks.js';
import change from './change.js';
import frame from './frame.js';
import insert from './insert.js';
import list from './list.js';
import mark from './mark.js';
import range from './range.js';
import style from './style.js';
import write from './write.js';

const lately = 'editor lately';

export default async function use(editor, name, value = null, button = null) {
  const tool = editor.tools[name];
  if (!tool) return;
  try { localStorage.setItem(lately, [...new Set([name, ...(localStorage.getItem(lately) ?? '').split(' ')])].slice(0, 8).join(' ').trim()); } catch { /* private window */ }
  if (tool.script) {
    const script = await import(`../Tools/${name}.js`);
    return script.default(editor, button, value);
  }
  const isRich = editor.mode === 'rich';
  const pick = async kind => (await import('./pick.js')).default(editor, name, button, kind);
  if (tool.asks) {
    const there = isRich && tool.is ? around(editor, editor.chosen ?? range(editor).startContainer, tool.is) ?? (editor.chosen?.matches(tool.is) ? editor.chosen : object(editor, tool)) : null;
    return (await import('./ask.js')).default(editor, name, there);
  }
  if (tool.puts && value === null) { if (tool.puts.length > 1) return pick('puts'); value = tool.puts[0][0]; }
  if (tool.pick && value === null) return pick(tool.pick);
  if (!isRich) { write.signs(editor, tool, value); return; }
  if (value !== null && tool.puts && !value.includes('<')) { write(editor, value); return; }
  change(editor, () => {
    if (tool.mark) mark(editor, tool.mark, tool.also);
    else if (tool.block) block(editor, tool.block);
    else if (tool.around) frame(editor, tool.around);
    else if (tool.list) list(editor, tool.list);
    else if (tool.style) { const [property, fixed] = tool.style; style(editor, property, value ?? (range(editor).collapsed || !isAll(editor, property, fixed) ? fixed : '')); }
    else if (tool.line) {
      const [property, fixed] = tool.line;
      const all = blocks(editor).map(one => (tool.on ? around(editor, one, tool.on) : one)).filter(Boolean);
      const isSame = value === null && all.every(one => one.style.getPropertyValue(property) === fixed);
      for (const one of all) { if (isSame || value === '') one.style.removeProperty(property); else one.style.setProperty(property, value ?? fixed); if (!one.getAttribute('style')) one.removeAttribute('style'); }
    } else insert(editor, value ?? tool.html);
  });
}

// A piece whose element is kept inside of it: a video, a formula
function object(editor, tool) {
  const piece = editor.chosen?.closest?.('[data-keeps]');
  if (!piece) return null;
  const template = document.createElement('template');
  template.innerHTML = piece.dataset.keeps;
  return template.content.firstElementChild?.matches(tool.is) ? piece : null;
}

function isAll(editor, property, value) {
  const { startContainer: node } = range(editor);
  for (let one = node.nodeType === 1 ? node.childNodes[0] ?? node : node; one && one !== editor.page; one = one.parentNode) if (one.style?.getPropertyValue(property) === value) return true;
  return false;
}
