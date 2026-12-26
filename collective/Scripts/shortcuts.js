// Keys for people who like them: / search, n new, j and k through a list, l like, ? the list of keys. They can be switched off
// under "Reading", and they do nothing while somebody writes.
import make from './make.js';
import open from './open.js';
import t from './t.js';

export default function shortcuts() {
  if (document.body.dataset.shortcuts === 'off') return;
  const things = () => [...document.querySelectorAll('#main [data-items] > *')].filter(one => one.offsetParent);
  let at = -1;
  const step = by => {
    const all = things();
    if (!all.length) return;
    at = Math.max(0, Math.min(all.length - 1, at + by));
    const link = all[at].querySelector('h2 a, h3 a, .title, a[href]') ?? all[at];
    link.focus({ preventScroll: true });
    all[at].scrollIntoView({ block: 'center', behavior: 'smooth' });
  };
  const keys = {
    '/': [t('Search'), () => document.querySelector('.top-search input, .view-words input')?.focus()],
    n: [t('New'), () => document.querySelector('a[href^="/do/publish"]')?.click()],
    j: [t('Next in the list'), () => step(1)],
    k: [t('Previous in the list'), () => step(-1)],
    l: [t('Like'), () => (things()[at] ?? document).querySelector('form[action="/do/like"] button')?.click()],
    h: [t('Home'), () => { location.href = '/'; }],
    '?': [t('Show these keys'), () => open(make('div', {}, make('h2', {}, t('Keys')), make('dl', { class: 'keys' }, Object.entries(keys).map(([key, [title]]) => [make('dt', {}, make('kbd', {}, key)), make('dd', {}, title)]))))],
  };
  document.addEventListener('keydown', event => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.isComposing || event.defaultPrevented) return;
    if (event.target.closest?.('input, textarea, select, [contenteditable], dialog, [popover]')) return;
    const key = keys[event.key];
    if (!key) return;
    event.preventDefault();
    key[1]();
  });
}
