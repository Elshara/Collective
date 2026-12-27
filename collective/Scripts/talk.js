// The conversation, which stands below every page: what somebody writes is sent, and the answer appears above the field, or in
// the conversation if that is the page. A number or the name of an offer chooses it. What is being built is renewed beside it.
// The conversation of this visit is kept in the browser.
import load from './load.js';
import open from './open.js';
import t from './t.js';
import wake from './wake.js';

export default function talk(box) {
  const field = box.querySelector('.talk-field');
  const area = field.elements.words;
  const sheet = box.querySelector('.talk-sheet');
  const log = document.querySelector('#main .talk-log') ?? sheet.querySelector('.talk-log');
  const beside = document.querySelector('#main .talk-beside');
  const start = document.querySelector('#main .talk-start');
  const isHere = one => one && (log.contains(one) || beside?.contains(one) || field.contains(one));
  const store = `talk ${box.dataset.person}`;
  let isBusy = false;

  const last = () => [...log.querySelectorAll('.said:not(.is-mine)')].pop();
  const fit = () => { area.style.blockSize = 'auto'; area.style.blockSize = `${Math.min(area.scrollHeight + 2, innerHeight * .4)}px`; };
  const keep = () => {
    if (!beside) return;
    try { sessionStorage.setItem(store, JSON.stringify({ version: document.body.dataset.version, log: [...log.children].slice(-30).map(one => one.outerHTML).join('').slice(-300000), beside: beside.innerHTML, draft: field.elements.draft.value, ask: field.elements.ask.value })); } catch { /* private window, or too much */ }
  };
  // The answers before are only there to be read: their questions have been answered
  const settle = () => { for (const form of log.querySelectorAll('form.talk-question')) form.closest('.said').classList.add('is-over'); };
  const close = () => { log.replaceChildren(); sheet.querySelector('.sheet-close').hidden = true; };
  // A long answer is shown from its beginning
  const add = one => {
    if (start) start.hidden = true; // until something new comes up
    log.append(one);
    wake(one);
    if (sheet?.contains(log)) { sheet.querySelector('.sheet-close').hidden = false; sheet.scrollTop = one.offsetTop; return; }
    one.scrollIntoView({ block: one.offsetHeight > innerHeight * .6 ? 'start' : 'nearest', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  };
  const mine = words => {
    const one = document.createElement('div');
    one.className = 'said is-mine';
    one.setAttribute('aria-live', 'off'); // nobody needs to hear again what they have just written
    one.append(Object.assign(document.createElement('span'), { className: 'only-heard', textContent: t('You:') }), Object.assign(document.createElement('p'), { textContent: words }));
    if (sheet?.contains(log)) log.replaceChildren(); // above the field there is only room for the last exchange
    add(one);
  };
  const says = (words, isBad = false) => {
    const one = document.createElement('div');
    one.className = `said${isBad ? ' is-bad' : ''}`;
    one.append(Object.assign(document.createElement('p'), { textContent: words }));
    add(one);
  };

  /** Shows what an address answers: in the conversation, as a dialog, or as the page that it is. */
  async function show(address, message = '') {
    const url = new URL(address, location.href);
    if (url.pathname.startsWith('/do/')) {
      url.searchParams.set('part', '1');
      open(await load(url, { as: 'text' }));
      return;
    }
    // What is being built has a page of its own; so has everything else that can be seen
    if (url.pathname !== '/say' || url.searchParams.has('draft') && !beside) { keep(); location.href = url.href; return; }
    url.searchParams.set('part', '1');
    const part = document.createRange().createContextualFragment(await load(url, { as: 'text' }));
    const news = part.querySelector('[data-beside]');
    const said = part.querySelector('.said');
    settle();
    if (news && beside) { beside.replaceChildren(...news.childNodes); wake(beside); }
    field.elements.draft.value = said?.dataset.draft ?? '';
    field.elements.ask.value = said?.dataset.ask ?? '';
    if (said && message) said.firstElementChild.after(Object.assign(document.createElement('p'), { textContent: message }));
    if (said) add(said);
    // A question that cannot be answered by writing, such as a picture, gets the focus itself
    const control = said?.querySelector('.talk-question :is(input[type=file], input[type=radio], input[type=checkbox], select)');
    (control ?? area).focus({ preventScroll: true });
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
      else if (answer.go === '/say') { settle(); beside?.replaceChildren(); field.elements.draft.value = field.elements.ask.value = ''; says(answer.message || t('Done')); area.focus(); keep(); }
      else await show(answer.go || '/', answer.message);
    } catch (error) { if (error.name !== 'AbortError') says(t('That did not work. Please try again.'), true); }
    isBusy = false;
    box.removeAttribute('aria-busy');
  }

  /** The offer that is meant by a number or a name. */
  const chosen = words => {
    const ways = [...(last()?.querySelectorAll('.way') ?? [])];
    const text = words.trim().toLowerCase().replace(/[.!]$/, '');
    return /^\d{1,2}$/.test(text) ? ways[text - 1] : ways.find(way => way.dataset.way?.toLowerCase().replace(/[?!.]$/, '') === text.replace(/[?!.]$/, ''));
  };

  area.addEventListener('input', fit);
  area.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); field.requestSubmit(); }
    if (event.key === 'Escape' && sheet?.contains(log) && log.children.length) { event.preventDefault(); close(); }
    // The arrow up brings back what was written last, as in a terminal
    if (event.key === 'ArrowUp' && !area.value) { const before = [...log.querySelectorAll('.is-mine p')].pop()?.textContent; if (before) { event.preventDefault(); area.value = before; fit(); } }
  });
  sheet?.querySelector('.sheet-close').addEventListener('click', () => { close(); area.focus(); });
  // The four buttons may also be chosen by writing their names
  const button = words => [...box.querySelectorAll('.dock-way')].find(way => way.textContent.trim().toLowerCase() === words.toLowerCase());
  document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || form.dataset.does || !isHere(form)) return;
    event.preventDefault();
    const address = form.getAttribute('action');
    if (form === field) {
      const words = area.value.trim();
      if (!words || isBusy) return;
      const way = field.elements.ask.value === '' ? chosen(words) ?? button(words) : null;
      const body = new FormData(field);
      area.value = '';
      fit();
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
  // A dialog may have changed what is being built
  document.addEventListener('close', async event => {
    const draft = field.elements.draft.value;
    if (event.target.localName !== 'dialog' || !draft || !beside) return;
    try {
      const part = document.createRange().createContextualFragment(await load(`/say?draft=${draft}&part=1`, { as: 'text', isQuiet: true }));
      const news = part.querySelector('[data-beside]');
      if (news) { beside.replaceChildren(...news.childNodes); wake(beside); keep(); }
    } catch { /* it stays as it was */ }
  }, true);

  // Whoever comes back to the home page finds the conversation as it was
  try {
    const kept = JSON.parse(sessionStorage.getItem(store) ?? 'null');
    // After a new version, it begins anew: what was said before may not work any more
    if (kept?.log && kept.version === document.body.dataset.version && location.pathname === '/' && !location.search && beside && log.children.length === 1) {
      log.setAttribute('aria-live', 'off');
      log.replaceChildren(document.createRange().createContextualFragment(kept.log));
      beside.innerHTML = kept.beside;
      field.elements.draft.value = kept.draft;
      field.elements.ask.value = kept.ask;
      wake(log);
      wake(beside);
      if (!start) log.lastElementChild?.scrollIntoView({ block: 'nearest' });
      setTimeout(() => log.setAttribute('aria-live', 'polite'), 500);
    }
  } catch { /* begins anew */ }
}
