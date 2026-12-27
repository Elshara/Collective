// The search field at the top: offers people, spaces, posts and pages while somebody types.
import load from './load.js';
import suggest from './suggest.js';

export default function search(input) {
  suggest(input, { from: words => load(`/part/suggest/all?words=${encodeURIComponent(words)}`, { isQuiet: true }), pick: one => { location.href = one.address; }, isFirstChosen: false, least: 2 });
}
