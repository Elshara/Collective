// Writes the headings of the text into its table of contents. Without one, nothing happens.
//
//     contents(editor)
import headings from './headings.js';
import make from '../make.js';

export default function contents(editor) {
  for (const nav of editor.page.querySelectorAll('nav.contents')) {
    const root = make('ol');
    const open = [{ list: root, level: 0 }];
    for (const { element, title, level } of headings(editor.page, true)) {
      if (!title) continue;
      while (open.length > 1 && open.at(-1).level >= level) open.pop();
      const item = make('li', {}, make('a', { href: `#${element.id}` }, title));
      let { list } = open.at(-1);
      if (!list) { list = make('ol'); open.at(-1).item.append(list); open.at(-1).list = list; }
      list.append(item);
      open.push({ item, list: null, level });
    }
    if (!root.childElementCount) root.append(make('li', {}, '…'));
    if (nav.innerHTML !== root.outerHTML) nav.replaceChildren(root);
    nav.contentEditable = 'false';
  }
}
