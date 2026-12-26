// Writes the marked text in capitals, in small letters, or with capitals where words or sentences begin.
//
//     letter_case('words'): <p>[hello <b>big world</b>]</p>  →  <p>[Hello <b>Big World]</b></p>
//     letter_case('sentences'): <p>[HELLO. HOW ARE YOU?]</p>  →  <p>[Hello. How are you?]</p>
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import drop from '../drop.js';
import { caret } from '../Editor/pick.js';
import make from '../make.js';
import range from '../Editor/range.js';
import steps from '../steps.js';
import t from '../t.js';
import texts from '../Editor/texts.js';

const ways = {
  upper: text => text.toLocaleUpperCase(),
  lower: text => text.toLocaleLowerCase(),
  words: (text, before) => text.toLocaleLowerCase().replace(/[\p{L}\p{N}]+(['’]\p{L}+)?/gu, (word, more, at) => (at === 0 && /[\p{L}\p{N}]$/u.test(before) ? word : word[0].toLocaleUpperCase() + word.slice(1))),
  sentences: (text, before) => text.toLocaleLowerCase().replace(/(^\s*|[.!?…]\s+)(\p{L})/gu, (all, start, letter, at) => (at === 0 && !/[.!?…]\s*$|^\s*$/.test(before) ? all : start + letter.toLocaleUpperCase())),
};

export default (editor, button, way = null) => {
  if (range(editor).collapsed) {
    // Without marked text, the word at the caret is meant
    const chosen = getSelection();
    chosen.modify?.('move', 'backward', 'word');
    chosen.modify?.('extend', 'forward', 'word');
  }
  const work = kind => change(editor, () => {
    const nodes = texts(range(editor));
    let before = '';
    for (const node of nodes) { const old = node.data; node.data = ways[kind](old, before); before = old; }
    if (nodes.length) choose(editor, nodes[0], 0, nodes.at(-1));
  });
  if (way) { work(way); return; }
  const titles = { sentences: t('As in a sentence'), words: t('Every Word With A Capital'), upper: t('CAPITALS'), lower: t('small letters') };
  const panel = make('div', { class: 'menu-list editor-pick' }, Object.entries(titles).map(([kind, title]) => make('button', { type: 'button', onclick: () => { panel.hidePopover(); editor.focus(); work(kind); } }, title)));
  steps(panel);
  drop(button?.isConnected ? button : caret(editor), panel, { ended: () => setTimeout(() => panel.remove()) });
  panel.firstElementChild.focus();
};
