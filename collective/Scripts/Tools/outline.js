// Shows all headings beside the text: a click goes there, the arrows move a whole section.
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import headings from '../Editor/headings.js';
import icon from '../icon.js';
import make from '../make.js';
import section from '../Editor/section.js';
import t from '../t.js';

export default (editor, button) => {
  const { box, page, room } = editor;
  const old = box.querySelector('.editor-outline');
  button?.setAttribute('aria-pressed', !old);
  if (old) { old.watch.disconnect(); old.remove(); return; }
  const list = make('ol');
  const panel = make('nav', { class: 'editor-outline', 'aria-label': t('Outline') }, make('h3', {}, t('Outline')), list);
  const shift = (element, by) => {
    const mine = section(element);
    const all = headings(page).filter(one => one.element.parentNode === element.parentNode).map(one => one.element);
    const level = Number(element.localName[1]);
    const equal = all.filter(one => Number(one.localName[1]) === level);
    const other = equal[equal.indexOf(element) + by];
    if (!other) return;
    change(editor, () => { if (by < 0) other.before(...mine); else section(other).at(-1).after(...mine); });
    show();
    [...list.querySelectorAll('button')].find(one => one.target === element && one.by === by)?.focus();
  };
  const show = () => {
    const all = headings(page);
    let last = 0;
    list.replaceChildren(...all.map(({ element, title, level }) => {
      const isWrong = last && level > last + 1;
      last = level;
      const arrow = by => Object.assign(make('button', { type: 'button', class: 'round plain small-button', 'aria-label': by < 0 ? t('Move this section up') : t('Move this section down'), onclick: () => shift(element, by) }, icon(by < 0 ? 'chevron-up' : 'chevron-down')), { target: element, by });
      return make('li', { style: `--level: ${level}`, class: isWrong ? 'is-wrong' : null }, make('button', { type: 'button', class: 'plain grow', title: isWrong ? t('A level is missing before this heading.') : null, onclick: () => { element.scrollIntoView({ block: 'center', behavior: 'smooth' }); const place = document.createRange(); place.selectNodeContents(element); choose(editor, place); } }, title || t('Without a text')), arrow(-1), arrow(1));
    }));
    if (!all.length) list.append(make('li', { class: 'quiet' }, t('There are no headings yet.')));
  };
  let clock;
  panel.watch = new MutationObserver(() => { clearTimeout(clock); clock = setTimeout(show, 300); });
  panel.watch.observe(page, { childList: true, characterData: true, subtree: true });
  room.before(panel);
  show();
};
