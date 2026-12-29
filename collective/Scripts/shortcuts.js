// Keys for people who like them. Some take an entry of the menu, wherever one is: which ones, stands beside each entry there (see Menu/keys.php). The others belong to
// what is on the page: j and k go through a list, l likes, the arrows go from one photo of an album to the next, / leads to the field for searching or writing, m to
// the last message. Those that somebody has given to a function of a toolbar work on every page. Single letters do nothing while somebody writes; all of them can be
// switched off under "Reading".
import pressed from './Menu/pressed.js';
import thingOf from './Menu/on.js';
import t from './t.js';

export default function shortcuts() {
  if (document.body.dataset.shortcuts === 'off') return;
  const ideas = () => [...document.querySelectorAll('#main [data-items] > *')].filter(one => one.offsetParent);
  let at = -1;
  // It goes on from where the keyboard is, also if it has come there in another way
  const now = all => { const here = all.findIndex(one => one.contains(document.activeElement)); return here < 0 ? at : here; };
  const step = by => {
    const all = ideas();
    if (!all.length) return;
    at = Math.max(0, Math.min(all.length - 1, now(all) + by));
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
    l: [t('Like'), () => (ideas()[now(ideas())] ?? document).querySelector('form[action="/do/like"] button')?.click()],
    m: [t('Go to the message'), () => [...document.querySelectorAll('.message, .toast')].pop()?.querySelector('a, button')?.focus()],
    ...(document.querySelector('.neighbours') && { [back]: [t('What stands before it'), () => go('prev'), '←'], [on]: [t('What comes next'), () => go('next'), '→'] }),
  };
  // Takes an entry of the menu, or of a toolbar, wherever it stands. It does the same as if somebody had pulled it down
  const bar = () => document.querySelector('.menu-bar');
  const holds = key => `[aria-keyshortcuts="${CSS.escape(key)}"]:not([aria-disabled])`;
  const onPage = key => document.querySelector(`[data-toolbar] ${holds(key)}`);
  const has = (key, among = 'keys') => (bar()?.dataset[among] ?? '').split(' ').includes(key);
  const take = async key => {
    // What one is on in a list comes first: a key for “Follow” follows that one, and not what is open
    const { about } = has(key, 'deeds') && document.activeElement?.closest('[data-items]') ? thingOf(document.activeElement) : {};
    const entry = !about && onPage(key) || (await (await import('./Menu/byKey.js')).default(about))?.querySelector(holds(key)) || onPage(key);
    if (entry) entry.click(); else (await import('./tell.js')).default(t('There is nothing here for this key.'));
  };
  document.addEventListener('keydown', event => {
    if (event.metaKey || event.isComposing || event.defaultPrevented || event.repeat && event.key !== 'j' && event.key !== 'k' || document.querySelector('dialog:modal')) return;
    const all = event.altKey && (event.key === '/' || event.code === 'Slash') ? ['Alt+/'] : pressed(event);
    // Several keys together work everywhere, also in the middle of a text
    const isAlone = !event.altKey && !event.ctrlKey && !/^F\d/.test(event.key);
    if (isAlone && event.target.closest?.('input, textarea, select, audio, video, [contenteditable], .menu-ways, [popover]')) return;
    const key = all.find(one => has(one) || onPage(one));
    if (isAlone && own[event.key] && !(event.key.startsWith('Arrow') && event.target.closest?.('[role=toolbar]'))) own[event.key][1](); else if (key) take(key); else return;
    event.preventDefault();
  });
}
