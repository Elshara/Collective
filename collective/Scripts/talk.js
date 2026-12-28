// The conversation: what somebody writes is sent, and the answer appears above the field. A number or the name of an offer chooses it. The conversation of this
// visit is kept in the browser.
import load from './load.js';
import open from './show.js';
import t from './t.js';
import wake from './wake.js';

export default function talk(box) {
  const field = box.querySelector('.talk-field');
  const area = field.elements.words;
  const log = box.querySelector('.talk-log');
  const isHere = one => one && (log.contains(one) || field.contains(one));
  const store = `talk ${document.body.dataset.person ?? ''}`;
  let isBusy = false;

  const last = () => [...log.querySelectorAll('.said:not(.is-mine)')].pop();
  const write = words => { area.value = words; area.dispatchEvent(new Event('input')); };
  const keep = () => {
    try { sessionStorage.setItem(store, JSON.stringify({ version: document.body.dataset.version, log: [...log.children].slice(-30).map(one => one.outerHTML).join('').slice(-300000), draft: field.elements.draft.value, ask: field.elements.ask.value })); } catch { /* private window, or too much */ }
  };
  // The answers before are only there to be read: their questions have been answered
  const settle = () => { for (const form of log.querySelectorAll('form.ask')) form.closest('.said').classList.add('is-over'); };
  // A long answer is shown from its beginning
  const add = one => {
    log.append(one);
    wake(one);
    one.scrollIntoView({ block: one.offsetHeight > innerHeight * .6 ? 'start' : 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  };
  const mine = words => {
    const one = document.createElement('div');
    one.className = 'said is-mine';
    one.setAttribute('aria-live', 'off'); // nobody needs to hear again what they have just written
    one.append(Object.assign(document.createElement('span'), { className: 'only-heard', textContent: t('You:') }), Object.assign(document.createElement('p'), { textContent: words }));
    add(one);
  };
  const says = (words, isBad = false) => {
    const one = document.createElement('div');
    one.className = `said${isBad ? ' is-bad' : ''}`;
    one.append(Object.assign(document.createElement('p'), { textContent: words }));
    add(one);
  };

  /** Shows what an address answers: in the conversation, in the menu, or as the page that it is. */
  async function show(address, message = '') {
    const url = new URL(address, location.href);
    if (url.pathname.startsWith('/do/')) { await open(url.href, { from: area }); return; }
    if (url.pathname !== '/say') { keep(); location.href = url.href; return; }
    url.searchParams.set('part', '1');
    const said = document.createRange().createContextualFragment(await load(url, { as: 'text' })).querySelector('.said');
    settle();
    field.elements.draft.value = said?.dataset.draft ?? '';
    field.elements.ask.value = said?.dataset.ask ?? '';
    if (said && message) said.firstElementChild.after(Object.assign(document.createElement('p'), { textContent: message }));
    if (said) add(said);
    // A question that cannot be answered by writing, such as a picture, gets the keyboard itself
    (said?.querySelector('.ask :is(input:not([type=hidden], [hidden]), textarea, select)') ?? area).focus({ preventScroll: true });
    keep();
  }

  /** Sends something, and shows where it leads. */
  async function send(address, body) {
    if (isBusy) return;
    isBusy = true;
    box.setAttribute('aria-busy', 'true');
    try {
      const answer = await load(address, { body });
      const problems = Object.values(answer.problems ?? {});
      if (problems.length || !answer.ok) { says(problems.join(' ') || answer.message, true); area.focus(); keep(); }
      else if (address.endsWith('/do/release')) await show(`/say?draft=${body.get('about')}`, answer.message);
      else if (answer.go === '/say') { settle(); field.elements.draft.value = field.elements.ask.value = ''; says(answer.message || t('Done')); area.focus(); keep(); }
      else await show(answer.opens || answer.go || '/', answer.message);
    } catch (error) { if (error.name !== 'AbortError') says(t('That did not work. Please try again.'), true); }
    isBusy = false;
    box.removeAttribute('aria-busy');
  }

  /** The offer that is meant by a number or a name; the parts of the menu can be named as well. */
  const chosen = words => {
    const plain = one => one?.trim().toLowerCase().replace(/[?!.]$/, '');
    const ways = [...(last()?.querySelectorAll('.way') ?? [])];
    const text = plain(words);
    return /^\d{1,2}$/.test(text) ? ways[text - 1] : ways.find(way => plain(way.dataset.way) === text) ?? [...document.querySelectorAll('.menu-way')].find(way => plain(way.textContent) === text);
  };

  area.addEventListener('keydown', event => {
    // The arrow up brings back what was written last, as in a terminal
    if (event.key === 'ArrowUp' && !area.value) { const before = [...log.querySelectorAll('.is-mine p')].pop()?.textContent; if (before) { event.preventDefault(); write(before); } }
  });
  document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || form !== field && form.dataset.does || !isHere(form)) return;
    event.preventDefault();
    const address = form.getAttribute('action');
    if (form === field) {
      const words = area.value.trim();
      if (!words || isBusy) return;
      const way = field.elements.ask.value === '' ? chosen(words) : null;
      const body = new FormData(field);
      write('');
      mine(words);
      if (way) { way.click(); return; }
      send(address, body);
      return;
    }
    const name = form.querySelector('.way')?.dataset.way;
    if (name && log.lastElementChild === form.closest('.said')) mine(name);
    send(address, new FormData(form, event.submitter));
  });
  document.addEventListener('click', event => {
    const link = event.target.closest?.('a[href^="/say?"]');
    if (!link || !isHere(link) || event.ctrlKey || event.metaKey || event.shiftKey || event.button) return;
    event.preventDefault();
    if (isBusy) return;
    if (link.dataset.way && log.lastElementChild === link.closest('.said')) mine(link.dataset.way);
    show(link.getAttribute('href')).catch(() => says(t('That did not work. Please try again.'), true));
  });

  // Whoever comes back finds the conversation as it was. After a new version, it begins anew: what was said before may not work any more
  try {
    const kept = JSON.parse(sessionStorage.getItem(store) ?? 'null');
    if (kept?.log && kept.version === document.body.dataset.version && !location.search && log.children.length === 1) {
      log.setAttribute('aria-live', 'off');
      log.replaceChildren(document.createRange().createContextualFragment(kept.log));
      field.elements.draft.value = kept.draft;
      field.elements.ask.value = kept.ask;
      wake(log);
      log.lastElementChild?.scrollIntoView({ block: 'nearest' });
      setTimeout(() => log.setAttribute('aria-live', 'polite'), 500);
    }
  } catch { /* begins anew */ }
}
