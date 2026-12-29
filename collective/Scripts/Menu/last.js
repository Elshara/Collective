// Remembers how to get back to the function that somebody has just taken from a menu: the same menu comes down again, and the keyboard is on that function. Whatever
// opens because of it takes the way back along (see panel.js); it is there only once.
//
//     keep(() => open(title, { to: ['menu:file/new', 'add:event'] }))    const back = last()
let way = null;

export const keep = back => { way = back; };

export default function last() {
  const back = way;
  way = null;
  return back;
}
