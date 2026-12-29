// Shows all keys that work here, in groups: those of the menu, those that take one of its entries, and those for what is on the page.
import byKey from './byKey.js';
import make from '../make.js';
import panel from '../panel.js';
import shortcuts from '../shortcuts.js';
import t from '../t.js';

export default async function allKeys() {
  const list = await byKey();
  const isMac = /mac|iphone|ipad/i.test(navigator.platform);
  const isOff = document.body.dataset.shortcuts === 'off';
  const texts = one => (one.querySelector('.pull-title') ?? one.firstElementChild ?? one).textContent.trim();
  const rows = all => make('dl', { class: 'keys' }, all.map(([key, title]) => [make('dt', {}, key.split(' ').map((one, n) => [n ? ' ' : null, make('kbd', {}, one)])), make('dd', {}, title)]));
  const titles = [...document.querySelectorAll('.menu-bar .menu-way[data-letter]')].filter(one => one.dataset.letter);
  const entries = [...list?.querySelectorAll('[aria-keyshortcuts]') ?? []];
  const groups = {
    [t('The menu')]: [[isMac || isOff ? 'Alt F9' : 'Alt', t('To the menu, and back')], ...(isOff ? [] : [['F10', t('The same')], ...titles.map(one => [`${isMac ? 'Ctrl Alt' : 'Alt'} ${one.dataset.letter.toUpperCase()}`, texts(one)])]), ['Alt F10', t('To the toolbars, from one to the next, and back')]],
    [t('In a menu')]: [['↑ ↓', t('From one entry to the next')], [document.documentElement.dir === 'rtl' ? '←' : '→', t('Into a menu, or to the next one')], ['Enter', t('Take it')], ['Esc', t('One step back')], ['Tab', t('Leave it')]],
    ...(isOff ? {} : { [t('Everywhere')]: entries.map(one => [one.getAttribute('aria-keyshortcuts').replaceAll('+', ' '), texts(one)]), [t('On the page')]: Object.entries(shortcuts.own ?? {}).map(([key, [title, , sign]]) => [sign ?? key.toUpperCase(), title]) }),
    [t('With an idea')]: [['Shift F10', t('What can be done with it')]],
    [t('With a function')]: [['Shift F10', t('Into which toolbar it can be put')]],
  };
  panel(make('div', {}, make('h2', {}, t('Keys')), Object.entries(groups).map(([title, all]) => [make('h3', { class: 'group-title' }, title), rows(all)]),
    isOff ? make('p', {}, t('Keys that consist of a single letter are switched off.'), ' ', make('a', { href: '/settings/reading' }, t('Change it'))) : null), { isHeadingFirst: true });
}
