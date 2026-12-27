// Keeps the place of the keyboard when a part of the page is replaced: remembers what has the focus, and returns a function
// that gives it to the same thing in the new part. If that is gone, or behind something that is closed, the same button of
// the idea next to it is the best place, then the idea itself, and else the heading of the list. What somebody has opened
// stays open.
//
//     const back = stay(old); old.replaceWith(fresh); back(fresh);
export default function stay(old) {
  const title = one => one.querySelector(':scope > summary')?.textContent.trim();
  const opened = [...old.querySelectorAll('details[open]:not(.menu)')].map(title);
  const open = fresh => { for (const one of fresh.querySelectorAll('details:not([open], .menu)')) if (opened.includes(title(one))) one.open = true; };
  const here = document.activeElement;
  if (here === old) return fresh => { open(fresh); fresh.focus({ preventScroll: true }); };
  if (!old.contains(here)) return open;
  const name = one => [one.localName, one.id, one.getAttribute('href') ?? '', one.getAttribute('aria-label') ?? one.textContent.trim()].join('|');
  const wanted = name(here);
  const box = here.closest('[data-list]');
  const ideas = [...(box ?? old).querySelectorAll('[data-idea]')];
  const at = ideas.indexOf(here.closest('[data-idea]'));
  const near = at < 0 ? [] : [...ideas.slice(at + 1), ...ideas.slice(0, at).reverse()].map(one => one.dataset.idea);
  const action = here.closest('form')?.getAttribute('action');
  const list = box?.dataset.list;
  return fresh => {
    open(fresh);
    if (document.activeElement !== document.body && document.activeElement?.isConnected) return;
    const find = (where, fits = () => true) => [...fresh.querySelectorAll(where)].find(one => fits(one) && !one.closest('details:not([open]) > :not(summary)'));
    let next = find('a[href], button, summary, select, textarea, input:not([type=hidden])', one => name(one) === wanted);
    if (action) for (const id of near) next ??= find(`[data-idea="${id}"] form[action="${action}"] button`);
    for (const id of near) next ??= find(`[data-idea="${id}"] :is([rel~=bookmark], a[href])`);
    if (!next && (next = (list && find(`[data-list="${list}"] :is(h1, h2, h3)`)) ?? find('h1, h2, h3'))) next.tabIndex = -1;
    next?.focus({ preventScroll: true });
  };
}
