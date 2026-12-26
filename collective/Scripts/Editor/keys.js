// What the keys do in the text: Enter, Tab, Delete, and the keys of the tools.
//
//     keys(editor)
import around from './around.js';
import blocks from './blocks.js';
import change from './change.js';
import choose from './choose.js';
import deeper from './deeper.js';
import enter from './enter.js';
import erase from './erase.js';
import higher from './higher.js';
import join from './join.js';
import make from '../make.js';
import range from './range.js';
import step from './step.js';
import type from './type.js';
import use from './use.js';
import write from './write.js';

const isMac = /Mac|iP(hone|ad)/.test(navigator.platform);

export default function keys(editor) {
  const { area, box, page, tools } = editor;
  const byKeys = new Map(Object.entries(tools).filter(([, tool]) => tool.keys).map(([name, tool]) => [tool.keys.toLowerCase(), name]));
  const native = ['cut', 'copy', 'paste', 'paste_plain', 'select_all'];
  const pressed = event => [event.ctrlKey || (isMac && event.metaKey) ? 'ctrl' : '', event.altKey ? 'alt' : '', event.shiftKey ? 'shift' : '', (event.code.match(/^(?:Key|Digit)(.)$/)?.[1] ?? event.key).toLowerCase()].filter(Boolean).join('+');
  box.addEventListener('keydown', event => {
    // Tools and panels inside of the editor have keys of their own; the editor itself may stand in a dialog
    const inside = event.target.closest('.editor-bar, dialog, [popover]');
    if (event.isComposing || event.defaultPrevented || (inside && !inside.contains(box))) return;
    // Ctrl+Enter sends everywhere; in a conversation Enter alone does, where there is a real keyboard
    if (event.key === 'Enter' && !event.shiftKey && !event.altKey && editor.form) {
      const isDirect = box.closest('[data-sends=enter]') && matchMedia('(hover: hover)').matches && !around(editor, range(editor).startContainer, 'li, pre, table, blockquote');
      if (event.ctrlKey || event.metaKey || isDirect) { event.preventDefault(); event.stopPropagation(); if (editor.page.textContent.trim() || editor.page.querySelector('img, video, audio, iframe, [data-keeps]') || editor.mode !== 'rich' || !isDirect) editor.form.requestSubmit(); return; }
    }
    if (event.altKey && event.key === 'F10') { event.preventDefault(); [...editor.bar.querySelectorAll('button[tabindex="0"]')].find(one => one.offsetParent)?.focus(); return; }
    // AltGr writes letters on many keyboards
    if (event.getModifierState?.('AltGraph')) return;
    const name = (event.ctrlKey || event.metaKey || event.altKey) && (byKeys.get(pressed(event)) ?? (pressed(event) === 'ctrl+shift+z' ? 'redo' : null));
    if (name === 'paste_plain') { editor.nextPaste = 'plain'; setTimeout(() => { editor.nextPaste = null; }, 1000); }
    if (!name || native.includes(name) || (editor.mode !== 'rich' && ['undo', 'redo'].includes(name))) return;
    event.preventDefault();
    event.stopPropagation();
    if (name === 'undo' || name === 'redo') step(editor, name === 'undo' ? -1 : 1); else use(editor, name);
  });
  page.addEventListener('keydown', event => {
    if (event.isComposing || event.defaultPrevented) return;
    if (event.key === 'Escape') { editor.isLeaving = true; return; }
    if (event.key !== 'Tab' || event.ctrlKey || event.altKey || event.metaKey) { if (!['Shift', 'Control', 'Alt', 'Meta'].includes(event.key)) editor.isLeaving = false; return; }
    // Tab moves items and goes through tables; everywhere else, and after Escape, it leaves the text as usual
    if (editor.isLeaving) { editor.isLeaving = false; return; }
    const { startContainer: node } = range(editor);
    const cell = around(editor, node, 'td, th');
    const item = around(editor, node, 'li');
    if (item && (!cell || cell.contains(item))) { event.preventDefault(); change(editor, () => (event.shiftKey ? higher : deeper)(editor)); return; }
    if (cell) {
      event.preventDefault();
      const cells = [...cell.closest('table').querySelectorAll('td, th')];
      const next = cells[cells.indexOf(cell) + (event.shiftKey ? -1 : 1)];
      if (next) { const place = document.createRange(); place.selectNodeContents(next); choose(editor, place); } else if (!event.shiftKey) change(editor, () => {
        const row = make('tr', {}, [...cell.parentNode.children].map(one => make(one.localName === 'th' && one.scope !== 'col' ? 'th' : 'td', { scope: one.scope === 'row' ? 'row' : null }, make('br'))));
        cell.parentNode.after(row);
        choose(editor, row.firstElementChild, 0);
      });
      return;
    }
    if (around(editor, node, 'pre') && !event.shiftKey) { event.preventDefault(); write(editor, '\t'); }
  });
  page.addEventListener('beforeinput', event => {
    const { data, inputType: kind } = event;
    if (event.isComposing && kind !== 'insertCompositionText') return;
    const now = range(editor);
    const isWide = !now.collapsed && (blocks(editor, now).length > 1 || (now.startContainer.nodeType === 1 && now.startContainer.childNodes[now.startOffset]?.nodeType === 1 && !around(editor, now.startContainer, 'p, li, td, th, h1, h2, h3, h4, h5, h6')));
    const done = work => { event.preventDefault(); change(editor, work); };
    const tool = { formatBold: 'bold', formatItalic: 'italic', formatUnderline: 'underline', formatStrikeThrough: 'strike', formatSuperscript: 'superscript', formatSubscript: 'subscript', insertOrderedList: 'numbers', insertUnorderedList: 'bullets', formatIndent: 'indent', formatOutdent: 'outdent', formatJustifyLeft: 'left', formatJustifyCenter: 'center', formatJustifyRight: 'right', formatJustifyFull: 'justify', formatRemove: 'clear', insertHorizontalRule: 'line' }[kind];
    if (tool) { event.preventDefault(); if (tools[tool]) use(editor, tool, tool === 'line' ? '<hr>' : null); return; }
    if (kind === 'historyUndo' || kind === 'historyRedo') { event.preventDefault(); step(editor, kind === 'historyUndo' ? -1 : 1); return; }
    if (kind === 'insertParagraph') { done(() => enter(editor)); page.querySelector('.is-here')?.scrollIntoView({ block: 'nearest' }); return; }
    if (kind === 'insertLineBreak') {
      if (around(editor, now.startContainer, 'pre')) { done(() => enter(editor)); return; }
      done(() => {
        erase(editor);
        const line = make('br');
        const place = range(editor);
        place.insertNode(line);
        // At the end of a paragraph, a browser shows a new line only when something follows
        if (!line.nextSibling || (line.nextSibling.nodeType === 3 && !line.nextSibling.length && !line.nextSibling.nextSibling)) line.after(make('br'));
        place.setStartAfter(line);
        place.collapse(true);
        choose(editor, place);
      });
      return;
    }
    if (kind.startsWith('delete')) {
      if (editor.chosen?.isConnected) { done(() => join(editor, -1)); return; }
      if (!now.collapsed) { if (isWide && kind !== 'deleteByDrag') done(() => erase(editor)); return; }
      const by = /Forward/.test(kind) ? 1 : -1;
      const [block] = blocks(editor, now);
      if (!block) return;
      event.isEdge = isEdge(editor, block, now, by);
      if (event.isEdge) done(() => join(editor, by));
      return;
    }
    if (kind === 'insertText' && data !== null && (isWide || editor.chosen?.isConnected)) { event.preventDefault(); if (editor.chosen) { enterAfter(editor); } write(editor, data); }
  });
  page.addEventListener('compositionstart', () => { editor.isComposing = true; if (blocks(editor).length > 1) erase(editor); });
  page.addEventListener('compositionend', () => { editor.isComposing = false; page.dispatchEvent(new InputEvent('input', { inputType: 'insertText', bubbles: true })); });
  page.addEventListener('input', event => { if (event.inputType === 'insertText' && event.data && !editor.isComposing) type(editor, event.data.at(-1)); });
  area.addEventListener('keydown', event => {
    if (event.key === 'Escape') { editor.isLeaving = true; return; }
    if (event.key === 'Tab' && !event.shiftKey && !editor.isLeaving && !event.ctrlKey && !event.altKey && area.value) { event.preventDefault(); write(editor, '\t'); }
    if (!['Shift', 'Tab'].includes(event.key)) editor.isLeaving = false;
  });
}

function isEdge(editor, block, now, by) {
  const part = document.createRange();
  part.selectNodeContents(block);
  if (by < 0) part.setEnd(now.startContainer, now.startOffset); else part.setStart(now.endContainer, now.endOffset);
  const rest = part.cloneContents();
  if (by > 0) for (const list of rest.querySelectorAll('ul, ol')) list.remove();
  return !rest.textContent.replace(/\u200b/g, '').replace(/^ $/, block.matches('.checklist > li') ? '' : ' ') && !rest.querySelector('img, video, audio, hr, [data-keeps], table') && rest.querySelectorAll('br').length < (by < 0 ? 1 : 2);
}

// Text typed while a picture is marked goes into a line after it
function enterAfter(editor) {
  const line = make('p', {}, make('br'));
  (around(editor, editor.chosen, 'figure') ?? editor.chosen).after(line);
  editor.chosen = null;
  choose(editor, line, 0);
}
