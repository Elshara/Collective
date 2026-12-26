// Makes the line below the text: how long it is, whether it is saved in this browser, and in which way it is written.
//
//     box.append(status(editor))
import count from './count.js';
import icon from '../icon.js';
import make from '../make.js';
import t from '../t.js';
import turn from './turn.js';

export default function status(editor) {
  const ways = { rich: t('As it looks'), markdown: 'Markdown', bbcode: 'BBCode', html: 'HTML' };
  const words = make('button', { type: 'button', class: 'plain', title: t('Count'), onclick: async () => (await import('../Tools/count.js')).default(editor) });
  const note = make('span', { class: 'editor-note grow', role: 'status' });
  const way = make('select', { 'aria-label': t('How do you want to write?'), title: t('How do you want to write?'), onchange: () => turn(editor, way.value) }, Object.entries(ways).map(([id, title]) => make('option', { value: id }, title)));
  const line = make('div', { class: 'editor-line' }, words, note, make('label', { class: 'editor-way' }, icon('pencil'), way));
  let clock;
  line.say = text => { note.textContent = text; };
  line.show = () => {
    way.value = editor.mode;
    clearTimeout(clock);
    clock = setTimeout(() => {
      const { characters, words: number } = count(editor.mode === 'rich' ? editor.page : editor.area.value);
      words.textContent = number === 1 ? t('1 word') : t('{n} words', { n: number });
      words.hidden = !number;
      const left = editor.most ? editor.most - (editor.mode === 'rich' ? characters : editor.area.value.length) : Infinity;
      line.classList.toggle('is-over', left < 0);
      if (left < Math.max(200, editor.most / 20)) note.textContent = left < 0 ? t('{n} characters too many', { n: -left }) : t('{n} characters left', { n: left });
    }, 200);
  };
  return line;
}
