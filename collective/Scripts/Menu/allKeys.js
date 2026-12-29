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
    [t('In a menu')]: [['↑ ↓', t('From one entry to the next')], [document.documentElement.dir === 'rtl' ? '←' : '→', t('Into a menu, or to the next one')], [t('A letter'), t('To the next entry that begins with it')], ['Enter', t('Take it')], ['Esc', t('One step back')], ['Tab', t('Leave it')]],
    [t('In a window')]: [['Esc', t('One step back, and in the end to where you have been on the page')], ['Enter', t('Keep the answer, and go on to the next question')]],
    ...(isOff ? {} : { [t('Everywhere')]: entries.map(one => [one.getAttribute('aria-keyshortcuts').replaceAll('+', ' '), texts(one)]), [t('On the page')]: Object.entries(shortcuts.own ?? {}).map(([key, [title, , sign]]) => [sign ?? key.toUpperCase(), title]) }),
    [t('The local menu')]: [['Shift F10', t('The menu “Local”, right where you are, for the one thing that you are on: an idea, a list, or the page. The key for menus and the right button do the same')], [t('On a function: {keys}', { keys: 'Shift F10' }), t('What it does, and where it can be put: into a toolbar, or into your own part of the local menu')]],
    [t('The menu of the browser')]: [['Shift F10', t('It comes by itself where you write, at links and pictures inside of a text, and where something is selected')], [t('Shift and the right button'), t('Everywhere. By keyboard, it is the last entry of the local menu')], [isMac ? 'Cmd L' : 'Ctrl L', t('Out of the page, to the address. From there, Alt and F10 belong to the browser')]],
  };
  panel(make('div', {}, make('h2', {}, t('Keys')), Object.entries(groups).map(([title, all]) => [make('h3', { class: 'group-title' }, title), rows(all)]),
    isOff ? make('p', {}, t('Keys that consist of a single letter are switched off.'), ' ', make('a', { href: '/settings/reading' }, t('Change it'))) : null), { isHeadingFirst: true });
}
