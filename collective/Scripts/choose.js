// The field for people or things: chips with pictures, found while typing.
import chips from './chips.js';
import load from './load.js';

export default function choose(input) {
  const known = JSON.parse(input.dataset.chosen || '[]');
  const address = new URL(input.dataset.from, location.origin);
  chips(input, { known, isMany: !!input.dataset.many, write: list => list.map(one => one.id).join(','), from: words => { address.searchParams.set('words', words); return load(address, { isQuiet: true }); } });
}
