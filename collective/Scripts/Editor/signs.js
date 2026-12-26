// A panel with many signs to choose from: emoji, letters, arrows. Words find them; the last ones stand first.
//
//     signs(editor, button, { title, groups, find, kept: 'editor emoji' })
import { caret } from './pick.js';
import drop from '../drop.js';
import make from '../make.js';
import t from '../t.js';
import write from './write.js';

export default function signs(editor, anchor, { title, groups, find, kept, dress = one => one.sign }) {
  let lately = [];
  try { lately = (localStorage.getItem(kept) ?? '').split(' ').filter(Boolean); } catch { /* private window */ }
  const byGroup = groups();
  const about = make('p', { class: 'signs-about', 'aria-hidden': 'true' }, '\u00a0');
  const tile = one => make('button', { type: 'button', class: 'sign', 'aria-label': one.about || one.names?.[0], title: one.about || one.names?.[0], onclick: () => take(one) }, dress(one));
  const search = make('input', { type: 'search', placeholder: t('Find a sign'), 'aria-label': t('Find a sign'), autocomplete: 'off' });
  const list = make('div', { class: 'signs-list' });
  const tabs = make('div', { class: 'signs-tabs' });
  let isHeld = false;
  const take = one => {
    const sign = dress(one);
    try { localStorage.setItem(kept, [...new Set([sign, ...lately])].slice(0, 24).join(' ')); } catch { /* private window */ }
    // With Shift, the panel stays for another one
    if (!isHeld) panel.hidePopover();
    write(editor, sign);
    if (isHeld) search.focus();
  };
  const all = byGroup.flatMap(group => group.all);
  const show = () => {
    const words = search.value.trim();
    if (words) { const found = find(words); list.replaceChildren(found.length ? make('div', { class: 'signs' }, found.map(tile)) : make('p', { class: 'quiet' }, t('Nothing found.'))); return; }
    const last = lately.map(sign => all.find(one => one.sign === sign) ?? { sign, about: sign }).filter(Boolean);
    list.replaceChildren(...[last.length ? make('section', {}, make('h3', {}, t('Lately')), make('div', { class: 'signs' }, last.map(tile))) : null, ...byGroup.map(group => { const part = make('section', { 'data-group': group.title }, make('h3', {}, t(group.title)), make('div', { class: 'signs' })); part.group = group; return part; })].filter(Boolean));
    // A group is made when somebody comes near it: there are thousands of signs
    const watch = new IntersectionObserver(entries => { for (const { isIntersecting, target } of entries) if (isIntersecting && target.group) { target.lastElementChild.append(...target.group.all.map(tile)); target.group = null; watch.unobserve(target); } }, { root: list, rootMargin: '300px' });
    for (const part of list.querySelectorAll('[data-group]')) { part.style.minHeight = `${2 + Math.ceil(part.group.all.length / 9) * 2.35}rem`; watch.observe(part); }
  };
  tabs.append(...byGroup.map(group => make('button', { type: 'button', class: 'sign', 'aria-label': t(group.title), title: t(group.title), onclick: () => { search.value = ''; show(); list.querySelector(`[data-group="${CSS.escape(group.title)}"]`).scrollIntoView({ block: 'start' }); } }, group.all[0].sign)));
  const panel = make('div', { class: 'signs-panel', role: 'dialog', 'aria-label': title }, search, tabs, list, about);
  search.addEventListener('input', show);
  panel.addEventListener('pointerover', event => { const one = event.target.closest('.signs .sign'); if (one) about.textContent = one.title; });
  panel.addEventListener('focusin', event => { const one = event.target.closest('.signs .sign'); if (one) about.textContent = one.title; });
  panel.addEventListener('pointerdown', event => { isHeld = event.shiftKey; });
  panel.addEventListener('keydown', event => {
    isHeld = event.shiftKey;
    const shown = [...list.querySelectorAll('.sign')];
    if (event.key === 'Escape') { event.stopPropagation(); panel.hidePopover(); editor.focus(); return; }
    if (event.key === 'Enter' && event.target === search) { event.preventDefault(); shown[0]?.click(); return; }
    const at = shown.indexOf(event.target);
    const row = at < 0 ? 0 : shown.filter(one => one.offsetTop === shown[at].offsetTop && one.parentNode === shown[at].parentNode).length;
    const to = at < 0 ? (event.key === 'ArrowDown' ? 0 : undefined) : { ArrowRight: at + 1, ArrowLeft: at - 1, ArrowDown: at + row, ArrowUp: at - row }[event.key];
    if (to === undefined) return;
    event.preventDefault();
    if (to < 0) search.focus(); else (shown[to] ?? shown.at(-1)).focus();
  });
  show();
  drop(anchor?.isConnected ? anchor : caret(editor), panel, { ended: () => setTimeout(() => panel.remove()) });
  search.focus({ preventScroll: true });
}
