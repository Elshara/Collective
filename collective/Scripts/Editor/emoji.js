// Finds emoji by their names and by words. Without words, returns all of them in their groups.
//
//     emoji('smil', 8)    emoji()
import text from '../Data/emoji.js';

let groups = null;

export default function emoji(words = '', most = 60) {
  if (!groups) {
    groups = [];
    for (const line of text.split('\n')) {
      if (line.startsWith('# ')) { groups.push({ title: line.slice(2), all: [] }); continue; }
      const [, sign, rest] = line.match(/^(\S+) (.*)$/) ?? [];
      if (!sign) continue;
      const [name, about = '', more = ''] = rest.split('|');
      groups.at(-1).all.push({ sign, names: name.split(' '), about, words: `${name} ${about} ${more}`.toLowerCase().replace(/_/g, ' ') });
    }
  }
  if (!words) return groups;
  const wanted = words.toLowerCase().replace(/_/g, ' ').split(/\s+/).filter(Boolean);
  const weight = one => (one.names.some(name => name.startsWith(wanted.join('_'))) ? 0 : 1) + (one.names.some(name => name === wanted.join('_')) ? -1 : 0);
  return groups.flatMap(group => group.all).filter(one => wanted.every(word => one.words.split(' ').some(part => part.startsWith(word)))).sort((a, b) => weight(a) - weight(b)).slice(0, most);
}
