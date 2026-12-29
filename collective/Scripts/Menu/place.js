// Puts a menu next to what it belongs to, below or beside it, and always where all of it can be seen. Where people write from right to left, it is the other way round.
// The title of a menu stays in sight. What somebody was on when they asked for the local menu may be covered, if there is not enough room above or below it.
//
//     place(list, title)    place(list, entry, 'beside')    place(list, { x: 20, y: 40 })
export default function place(list, from, side = 'below') {
  const [edge, isTurned] = [6, document.documentElement.dir === 'rtl'];
  const box = from.getBoundingClientRect?.() ?? { left: from.x, right: from.x, top: from.y, bottom: from.y };
  list.style.maxHeight = '';
  const [width, height] = [list.offsetWidth, list.offsetHeight];
  let left;
  let top;
  let most = innerHeight - 2 * edge;
  if (side === 'below') {
    left = isTurned ? box.right - width : box.left;
    const [below, above] = [innerHeight - box.bottom - edge, box.top - edge];
    const isAbove = height > below && above > below;
    if (height <= Math.max(below, above) || from.hasAttribute?.('aria-haspopup')) most = Math.max(120, isAbove ? above : below);
    top = isAbove ? box.top - Math.min(height, most) : box.bottom;
  } else {
    const [before, after] = [box.left - width, box.right];
    const fits = { before: before >= edge, after: after + width <= innerWidth - edge };
    left = isTurned ? (fits.before || !fits.after ? before : after) : (fits.after || !fits.before ? after : before);
    // The first entry stands at the height of the one that has led to it
    top = box.top - (list.firstElementChild?.offsetTop ?? 0);
  }
  Object.assign(list.style, {
    maxHeight: `${most}px`,
    left: `${Math.max(edge, Math.min(left, innerWidth - edge - width))}px`,
    top: `${Math.max(edge, Math.min(top, innerHeight - edge - Math.min(height, most)))}px`,
  });
}
