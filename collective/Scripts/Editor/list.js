// Makes the touched paragraphs a list, changes the kind of a list, or makes paragraphs of it again.
//
//     list('ul'): <p>[a</p><p>b]</p><p>c</p>  →  <ul><li>[a</li><li>b]</li></ul><p>c</p>
//     list('ul'): <ul><li>a</li><li>b[]</li><li>c</li></ul>  →  <ul><li>a</li></ul><p>b[]</p><ul><li>c</li></ul>
//     list('ol.steps'): <ul><li>[a</li><li>b]</li></ul>  →  <ol class="steps"><li>[a</li><li>b]</li></ol>
//     list('ul'): <ul><li>a</li></ul><p>b[]</p>  →  <ul><li>a</li><li>b[]</li></ul>
//     list('ul.checklist'): <ol><li>a[]</li></ol>  →  <ul class="checklist"><li><input type="checkbox"> a[]</li></ul>
//     list('ul'): <ul class="checklist"><li><input type="checkbox"> a[]</li></ul>  →  <ul><li>a[]</li></ul>
import around from './around.js';
import blocks from './blocks.js';
import isEmpty from './isEmpty.js';
import keep from './keep.js';
import make from '../make.js';
import release from './release.js';
import rename from './rename.js';

export default function list(editor, what) {
  const [name, ...classes] = what.split('.');
  const isIt = one => one?.localName === name && one.className === classes.join(' ');
  const isTicked = classes.includes('checklist');
  // Boxes to tick come and go with the kind of the list
  const dress = item => {
    const box = item.querySelector(':scope > input[type=checkbox]');
    if (isTicked && !box) { if (isEmpty(item)) item.querySelector(':scope > br')?.remove(); item.prepend(make('input', { type: 'checkbox' }), ' '); }
    if (!isTicked && box) { if (box.nextSibling?.nodeType === 3) box.nextSibling.data = box.nextSibling.data.replace(/^ /, ''); box.remove(); }
  };
  keep(editor, () => {
    const all = blocks(editor).filter(one => !one.matches('td, th, caption, summary, figcaption'));
    const items = all.map(one => around(editor, one, 'li'));
    if (items.length && items.every(Boolean)) {
      const lists = new Set(items.map(item => item.parentNode));
      if ([...lists].every(isIt)) { new Set(items).forEach(release); return; }
      for (const one of lists) { const made = rename(one, what); [...made.children].forEach(dress); }
      return;
    }
    let made = null;
    for (const one of all) {
      if (around(editor, one, 'li')) continue;
      if (!made || made.nextElementSibling !== one) {
        if (isIt(one.previousElementSibling)) made = one.previousElementSibling;
        else { made = make(name, { class: classes.join(' ') || null }); one.before(made); }
      }
      const item = make('li');
      item.append(...one.childNodes);
      one.remove();
      made.append(item);
      dress(item);
    }
    const next = made?.nextElementSibling;
    if (isIt(next)) { made.append(...next.children); next.remove(); }
  });
}
