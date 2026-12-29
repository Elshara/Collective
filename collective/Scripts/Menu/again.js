// Finds an element again after its part of the page has been renewed: itself, or what is called the same and leads to the same. What cannot be seen does not count.
export default function again(one) {
  const isThere = here => !!here?.isConnected && here !== document.body && (here.checkVisibility?.() ?? here.getClientRects().length > 0);
  if (!one || isThere(one)) return one;
  const name = here => [here.id, here.getAttribute('href') ?? '', here.getAttribute('aria-label') ?? here.textContent.trim()].join('|');
  return [...document.querySelectorAll(one.localName)].find(here => isThere(here) && name(here) === name(one)) ?? null;
}
