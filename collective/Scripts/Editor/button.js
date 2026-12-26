// Makes the button of a tool.
//
//     button(editor, 'bold')    button(editor, 'bold', { isLong: true })
import icon from '../icon.js';
import make from '../make.js';
import use from './use.js';

const isMac = /Mac|iP(hone|ad)/.test(navigator.platform);

export default function button(editor, name, { isLong = false, title = null } = {}) {
  const tool = editor.tools[name];
  const keys = tool.keys ? button.keys(tool.keys) : '';
  const isMenu = (tool.puts?.length > 1) || (tool.pick && tool.pick !== 'colour');
  return make('button', {
    type: 'button', class: isLong ? 'editor-tool is-long' : 'editor-tool', 'data-tool': name, 'aria-label': isLong ? null : tool.title, title: [title ?? tool.title, keys && `(${keys})`, tool.about && `\n${tool.about}`].filter(Boolean).join(' '),
    'aria-haspopup': isMenu || tool.pick ? 'true' : (tool.asks ? 'dialog' : null), 'aria-keyshortcuts': tool.keys?.replaceAll('Ctrl', isMac ? 'Meta' : 'Control') ?? null, tabindex: '-1',
    onclick: event => use(editor, name, null, event.currentTarget),
  }, icon(tool.icon), isLong ? make('span', { class: 'grow' }, tool.title) : null, isLong && keys ? make('kbd', {}, keys) : null);
}

// How keys are written on this device
button.keys = keys => (isMac ? keys.replace('Ctrl', '⌘').replace('Alt', '⌥').replace('Shift', '⇧').replaceAll('+', '') : keys).replace('ArrowUp', '↑').replace('ArrowDown', '↓').replace('Backspace', '⌫');
