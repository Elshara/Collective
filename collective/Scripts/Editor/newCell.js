// Makes an empty cell that fits next to another one.
//
//     newCell(neighbour)
import make from '../make.js';

export default function newCell(like, isHead = like?.localName === 'th') {
  return make(isHead ? 'th' : 'td', { scope: isHead ? like.getAttribute('scope') : null, style: like?.style.textAlign ? `text-align: ${like.style.textAlign}` : null }, make('br'));
}
