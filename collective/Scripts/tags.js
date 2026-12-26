// The field for tags: chips, with suggestions from tags that others use.
import chips from './chips.js';
import load from './load.js';

export default function tags(input) {
  const known = input.value.split(',').map(one => one.trim()).filter(Boolean).map(title => ({ id: title, title }));
  chips(input, { known, isFree: true, write: list => list.map(one => one.title).join(', '), from: words => load(`${input.dataset.from}?words=${encodeURIComponent(words)}`, { isQuiet: true }) });
}
