// Keys for people who like them. Some take an entry of the menu, wherever one is: which ones, stands beside each entry there (see Menu/keys.php). The others belong to
// what is on the page: j and k go through a list, l likes, the arrows go from one photo of an album to the next, / leads to the field for searching or writing, m to
// the last message. They do nothing while somebody writes, and can be switched off under "Reading".
import t from './t.js';

export default function shortcuts() {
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
  const own = shortcuts.own = {
    '/': [t('Search or write'), () => { const field = document.querySelector('#main input[type=search], #talk-words'); if (field) field.focus(); else take('S'); }],
    j: [t('Next in the list'), () => step(1)],
    k: [t('Previous in the list'), () => step(-1)],
    l: [t('Like'), () => (ideas()[at] ?? document).querySelector('form[action="/do/like"] button')?.click()],
    m: [t('Go to the message'), () => [...document.querySelectorAll('.message, .toast')].pop()?.querySelector('a, button')?.focus()],
    ...(document.querySelector('.neighbours') && { [back]: [t('What stands before it'), () => go('prev'), '←'], [on]: [t('What comes next'), () => go('next'), '→'] }),
  };
  // Takes an entry of the menu. It does the same as if somebody had pulled it down
  const inMenu = (document.querySelector('.menu-bar')?.dataset.keys ?? '').split(' ').filter(Boolean);
  const take = async key => {
    await (await import('./Menu/lists.js')).default();
    const entry = document.querySelector(`.menu-bar .pull [aria-keyshortcuts="${CSS.escape(key)}"]:not([aria-disabled])`);
    if (entry) entry.click(); else (await import('./tell.js')).default(t('There is nothing here for this key.'));
  };
  document.addEventListener('keydown', event => {
    if (event.ctrlKey || event.metaKey || event.isComposing || event.defaultPrevented || document.querySelector('dialog:modal')) return;
    // Finding a function works everywhere, also in the middle of a text
    if (event.altKey) { if ((event.key === '/' || event.code === 'Slash') && inMenu.includes('Alt+/')) { event.preventDefault(); take('Alt+/'); } return; }
    if (event.target.closest?.('input, textarea, select, audio, video, [contenteditable], .menu-bar, [popover]')) return;
    const key = event.key.length === 1 ? event.key.toUpperCase() : event.key;
    if (own[event.key]) own[event.key][1](); else if (inMenu.includes(key) && !event.repeat) take(key); else return;
    event.preventDefault();
  });
}
