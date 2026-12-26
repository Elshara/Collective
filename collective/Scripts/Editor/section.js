// Returns a heading with everything that belongs to it: all parts until the next heading of the same or a higher level.
//
//     section(heading)
export default function section(heading) {
  const level = Number(heading.localName[1]);
  const all = [heading];
  for (let one = heading.nextElementSibling; one && !(/^h[1-6]$/.test(one.localName) && Number(one.localName[1]) <= level); one = one.nextElementSibling) all.push(one);
  return all;
}
