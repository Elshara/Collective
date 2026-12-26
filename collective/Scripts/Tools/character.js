// Signs that no keyboard has, in groups and found by their names. A number finds the sign with this code.
import signs from '../Editor/signs.js';
import t from '../t.js';
import text from '../Data/characters.js';

let groups = null;
const read = () => {
  if (groups) return groups;
  groups = [];
  for (const line of text.split('\n')) {
    if (line.startsWith('# ')) { groups.push({ title: line.slice(2), all: [] }); continue; }
    const [, sign, about] = line.match(/^(\S+) (.*)$/) ?? [];
    if (sign) groups.at(-1).all.push({ sign, about });
  }
  return groups;
};
const find = words => {
  const code = words.match(/^(?:U\+|0x|&#x)?([0-9a-f]{2,6});?$/i);
  const wanted = words.toLowerCase().split(/\s+/);
  const found = read().flatMap(group => group.all).filter(one => wanted.every(word => one.about.toLowerCase().includes(word))).slice(0, 120);
  const number = code ? parseInt(code[1], 16) : 0;
  if (number > 31 && number < 0x110000 && !(number >= 0xd800 && number < 0xe000)) found.unshift({ sign: String.fromCodePoint(number), about: `U+${code[1].toUpperCase().padStart(4, '0')}` });
  return found;
};

export default (editor, button) => signs(editor, button, { title: t('Special character'), groups: read, find, kept: 'editor characters' });
