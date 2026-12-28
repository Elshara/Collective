// Keys for people who like them: 1 to 3 the parts of the menu, n new, / the field for writing or searching, j and k through a list, the arrows from one photo of an
// album to the next, l like, z take back what was done last, m to the message about it, ? the list of keys. They can be switched off under
// "Reading", and they do nothing while somebody writes. Alt and F9 leads to the menu from everywhere, also out of a text, and back again.
import make from './make.js';
import panel from './panel.js';
import t from './t.js';

export default function shortcuts() {
  let before = null;
  document.addEventListener('keydown', event => {
    const bar = document.querySelector('.menu-bar');
    if (event.key !== 'F9' || !event.altKey || event.ctrlKey || event.metaKey || !bar || document.querySelector('dialog[open]')) return;
    event.preventDefault();
    if (bar.contains(document.activeElement)) { (before?.isConnected ? before : document.querySelector('#main'))?.focus(); return; }
    before = document.activeElement;
    (bar.querySelector('.panel-inside :is(a[href], button, input:not([type=hidden]), textarea, select)') ?? bar.querySelector('.menu-way'))?.focus();
  });
  if (document.body.dataset.shortcuts === 'off') return;
  const ideas = () => [...document.querySelectorAll('#main [data-items] > *')].filter(one => one.offsetParent);
  let at = -1;
  const step = by => {
    const all = ideas();
    if (!all.length) return;
    at = Math.max(0, Math.min(all.length - 1, at + by));
    const link = all[at].querySelector('[rel~=bookmark], a[href]') ?? all[at];
    link.focus({ preventScroll: true });
    all[at].scrollIntoView({ block: 'center', behavior: 'smooth' });
  };
  // Where people write from right to left, the next one is on the left
  const [back, on] = document.documentElement.dir === 'rtl' ? ['ArrowRight', 'ArrowLeft'] : ['ArrowLeft', 'ArrowRight'];
  const go = rel => document.querySelector(`.neighbours a[rel=${rel}]`)?.click();
  const add = () => document.querySelector('.menu-way[href^="/add"], a[href^="/do/publish"]')?.click();
  const keys = {
    ...Object.fromEntries([...document.querySelectorAll('.menu-way')].map((way, n) => [`${n + 1}`, [way.textContent.trim(), () => way.click()]])),
    n: [t('New'), add],
    '/': [t('Write or search'), () => { const field = document.querySelector('#main input[type=search], #talk-words'); if (field) field.focus(); else add(); }],
    j: [t('Next in the list'), () => step(1)],
    k: [t('Previous in the list'), () => step(-1)],
    l: [t('Like'), () => (ideas()[at] ?? document).querySelector('form[action="/do/like"] button')?.click()],
    h: [t('Home'), () => { location.href = '/'; }],
    ...(document.body.dataset.person && { z: [t('Take back what I have just done'), async () => (await import('./undo.js')).default()] }),
    m: [t('Go to the message'), () => [...document.querySelectorAll('.message, .toast')].pop()?.querySelector('a, button')?.focus()],
    ...(document.querySelector('.neighbours') && { [back]: [t('What stands before it'), () => go('prev'), '←'], [on]: [t('What comes next'), () => go('next'), '→'] }),
    '?': [t('Show these keys'), () => panel(make('div', {}, make('h2', {}, t('Keys')), make('dl', { class: 'keys' }, [...Object.entries(keys), ['', [t('To the menu, and back'), null, 'Alt F9']], ['', [t('Close'), null, 'Esc']]].map(([key, [title, , sign]]) => [make('dt', {}, make('kbd', {}, sign ?? key)), make('dd', {}, title)]))), { from: document.activeElement })],
  };
  document.addEventListener('keydown', event => {
    if (event.ctrlKey || event.metaKey || event.altKey || event.isComposing || event.defaultPrevented) return;
    if (event.target.closest?.('input, textarea, select, audio, video, [contenteditable], dialog, .panel, [popover]')) return;
    const key = keys[event.key];
    if (!key) return;
    event.preventDefault();
    key[1]();
  });
}
