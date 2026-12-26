// Keeps the place of the keyboard when a part of the page is replaced: remembers what has the focus, and returns a function
// that gives it to the same thing in the new part. If that is gone, the idea next to it is the best place, or else the
// first heading.
//
//     const back = stay(old); old.replaceWith(fresh); back(fresh);
export default function stay(old) {
  const here = document.activeElement;
  if (!old.contains(here) || here === old) return () => {};
  const name = one => [one.localName, one.id, one.getAttribute('href') ?? '', one.getAttribute('aria-label') ?? one.textContent.trim()].join('|');
  const wanted = name(here);
  const ideas = [...old.querySelectorAll('[data-idea]')];
  const at = ideas.indexOf(here.closest('[data-idea]'));
  const near = at < 0 ? [] : [...ideas.slice(at + 1), ...ideas.slice(0, at).reverse()].map(one => one.dataset.idea);
  return fresh => {
    if (document.activeElement !== document.body && document.activeElement?.isConnected) return;
    let next = [...fresh.querySelectorAll('a[href], button, summary, select, textarea, input:not([type=hidden])')].find(one => name(one) === wanted);
    for (const id of near) next ??= fresh.querySelector(`[data-idea="${id}"] :is([rel~=bookmark], a[href])`);
    if (!next && (next = fresh.querySelector('h1, h2, h3'))) next.tabIndex = -1;
    next?.focus({ preventScroll: true });
  };
}
