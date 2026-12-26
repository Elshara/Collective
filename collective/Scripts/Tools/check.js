// Looks for what makes a text hard to read for some people, or hard to find for search engines, and helps to mend it.
import change from '../Editor/change.js';
import choose from '../Editor/choose.js';
import contrast from '../Editor/contrast.js';
import headings from '../Editor/headings.js';
import icon from '../icon.js';
import make from '../make.js';
import open from '../open.js';
import rename from '../Editor/rename.js';
import t from '../t.js';
import use from '../Editor/use.js';

export default async editor => {
  if (editor.mode !== 'rich') await (await import('../Editor/turn.js')).default(editor, 'rich');
  const { page } = editor;
  const all = selector => [...page.querySelectorAll(selector)].filter(one => !one.closest('[data-keeps]'));
  const words = one => one.textContent.replace(/\u200b/g, '').trim();
  const mark = one => { const place = document.createRange(); if (one.matches('img, video, audio, hr, .object')) place.selectNode(one); else place.selectNodeContents(one); choose(editor, place); one.scrollIntoView({ block: 'center' }); };
  const ask = name => one => { mark(one); setTimeout(() => use(editor, name), 60); };
  const find = () => {
    const found = [];
    const add = (one, title, about, mend = null, isBad = true) => found.push({ one, title, about, mend, isBad });
    for (const one of all('img')) if (!one.alt.trim()) add(one, t('A picture without a description'), t('People who cannot see it, and search engines, do not know what it shows.'), [t('Describe it'), ask('picture')]);
    let last = 1;
    for (const { element, title, level } of headings(page)) {
      if (!title) add(element, t('A heading without a text'), t('It appears in the outline and says nothing.'), [t('Take it away'), one => change(editor, () => one.remove())]);
      else if (level > last + 1) add(element, t('A level of headings is missing before “{title}”', { title }), t('After a heading of level {last} comes one of level {next}.', { last, next: last + 1 }), [t('Change it to level {n}', { n: last + 1 }), one => change(editor, () => rename(one, `h${last + 1}`))]);
      last = level;
    }
    for (const one of all('p')) {
      const text = words(one);
      if (text && text.length < 90 && one.childElementCount === 1 && one.firstElementChild.matches('strong, b') && words(one.firstElementChild) === text && !/[.!?:,;]$/.test(text) && one.nextElementSibling?.matches('p, ul, ol')) add(one, t('“{title}” looks like a heading', { title: text }), t('As a real heading, it helps people to find their way.'), [t('Make it a heading'), line => change(editor, () => { const made = rename(line, 'h2'); made.replaceChildren(...made.firstElementChild.childNodes); })], false);
      if (/^([-•*–]|\d+[.)])\s/.test(text) && /^([-•*–]|\d+[.)])\s/.test(words(one.nextElementSibling ?? make('i')))) add(one, t('A list written by hand'), t('A real list is announced as such, and its lines stay in place.'), [t('Go there'), mark], false);
      if (text.split(/\s+/).length > 180) add(one, t('A very long paragraph'), t('Shorter ones are easier to read, above all on a phone.'), [t('Go there'), mark], false);
      if (text.length > 30 && text === text.toUpperCase() && /\p{Lu}/u.test(text)) add(one, t('A paragraph in capitals'), t('It is hard to read, and some programs spell it letter by letter.'), [t('Write it normally'), line => { mark(line); use(editor, 'letter_case', 'sentences'); }], false);
    }
    for (const one of all('a[href]')) {
      const text = words(one) || one.querySelector('img')?.alt || one.getAttribute('aria-label') || '';
      if (!text) add(one, t('A link without a text'), t('Nobody can see where it leads.'), [t('Change it'), ask('link')]);
      else if (/^(here|click here|this|link|more|read more|hier|mehr|ici|aquí|qui)[.…]?$/i.test(text)) add(one, t('The link “{text}” says nothing', { text }), t('Say where it leads: “All roses” is better than “here”.'), [t('Change it'), ask('link')]);
      const target = one.getAttribute('href');
      if (target.length > 1 && target.startsWith('#') && !page.querySelector(`[id="${CSS.escape(target.slice(1))}"], [id="t-${CSS.escape(target.slice(1).replace(/^t-/, ''))}"]`)) add(one, t('The link “{text}” leads nowhere', { text }), t('There is no place with the name {name} in this text.', { name: target }), [t('Change it'), ask('link')]);
    }
    for (const one of all('table')) if (!one.querySelector('th')) add(one, t('A table without headings'), t('Somebody who listens to it does not know what the numbers mean.'), [t('The first row has them'), table => { mark(table.rows[0].cells[0]); use(editor, 'row_head'); }]);
    for (const one of all('video')) if (!one.querySelector('track')) add(one, t('A video without subtitles'), t('Many people watch without sound, some cannot hear it.'), [t('Add them'), ask('video')], false);
    for (const one of all('[style*=color], mark, font')) {
      const ratio = words(one) ? contrast(one, page) : 21;
      if (ratio < 4.5) add(one, t('“{text}” is hard to see', { text: words(one).slice(0, 40) }), t('Its colour is too similar to what is behind it ({n} : 1; at least 4.5 : 1 is needed).', { n: ratio.toFixed(1) }), [t('Use the normal colour'), part => change(editor, () => { for (const name of ['color', 'background-color', 'background']) part.style.removeProperty(name); if (!part.getAttribute('style')) part.removeAttribute('style'); })]);
    }
    if (words(page).split(/\s+/).length > 400 && !headings(page).length) add(page.firstElementChild, t('A long text without headings'), t('With headings, people find what they are looking for, and so do search engines.'), null, false);
    return found.sort((a, b) => b.isBad - a.isBad);
  };
  const list = make('ul', { class: 'editor-check' });
  const count = make('p', { class: 'quiet', role: 'status' });
  const show = () => {
    const found = find();
    count.textContent = found.length ? (found.length === 1 ? t('One thing could be better.') : t('{n} things could be better.', { n: found.length })) : t('Everything is fine: the pictures have descriptions, the headings are in order, the links say where they lead.');
    list.replaceChildren(...found.map(({ one, title, about, mend, isBad }) => make('li', { class: isBad ? 'is-bad' : null }, icon(isBad ? 'circle-alert' : 'lightbulb'), make('div', { class: 'grow' }, make('b', {}, title), make('p', {}, about)), mend && make('button', { type: 'button', class: 'small-button', onclick: () => { if (mend[1] === mark || /ask|setTimeout/.test(mend[1].toString())) { dialog.close(); mend[1](one); return; } mend[1](one); show(); } }, mend[0]))));
  };
  const dialog = open(make('div', {}, make('h2', {}, t('Check')), count, list), { ended: () => editor.focus() });
  show();
};
