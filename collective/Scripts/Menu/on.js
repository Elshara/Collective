// Says on which thing of the page an element is: the number of the idea, and of what it stands in, if that can be sorted there. The local menu is about it. Beside all
// ideas it is about the page itself, and there is nothing to say.
//
//     on(link)    // { about: '25', in: '7' }    or { }
export default function on(one) {
  const about = one?.closest?.('#main [data-idea]')?.dataset.idea;
  const holder = one?.closest?.('[data-in]')?.dataset.in;
  return about ? { about, ...(holder && holder !== about && { in: holder }) } : {};
}
