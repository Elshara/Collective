// Takes the look of the text at the caret; what is marked next gets it. Escape forgets it.
import around from '../Editor/around.js';
import blocks from '../Editor/blocks.js';
import change from '../Editor/change.js';
import mark from '../Editor/mark.js';
import range from '../Editor/range.js';
import rename from '../Editor/rename.js';
import keep from '../Editor/keep.js';
import t from '../t.js';
import tell from '../tell.js';

const marks = 'strong, b, em, i, u, s, del, ins, mark, small, sub, sup, code, kbd, span:not([id])';

export default (editor, button) => {
  const { page } = editor;
  if (editor.brush) { editor.brush(); return; }
  const from = range(editor).startContainer;
  const looks = [];
  for (let one = around(editor, from, marks); one; one = around(editor, one.parentNode, marks)) looks.push(one.cloneNode(false));
  const [line] = blocks(editor);
  const kind = line?.matches('h1, h2, h3, h4, h5, h6, p') ? line.cloneNode(false) : null;
  const give = () => {
    if (getSelection().isCollapsed || !page.contains(getSelection().anchorNode)) return;
    change(editor, () => {
      for (const look of looks.reverse()) { const { class: names, ...has } = Object.fromEntries([...look.attributes].map(({ name, value }) => [name, value])); mark(editor, [look.localName, ...(names ?? '').split(' ')].filter(Boolean).join('.'), '', has); }
      const all = blocks(editor);
      if (kind && (all.length > 1 || all[0]?.textContent === range(editor).toString())) keep(editor, () => { for (const one of all) if (one.matches('p, h1, h2, h3, h4, h5, h6')) { const made = rename(one, [kind.localName, ...kind.classList].join('.')); if (kind.getAttribute('style')) made.setAttribute('style', kind.getAttribute('style')); } });
    });
    end();
  };
  const press = event => { if (event.key === 'Escape') end(); };
  const end = () => { page.classList.remove('has-brush'); button?.setAttribute('aria-pressed', 'false'); page.removeEventListener('pointerup', give); page.removeEventListener('keyup', late); page.removeEventListener('keydown', press); editor.brush = null; };
  const late = event => { if (event.key === 'Shift') give(); };
  editor.brush = end;
  page.classList.add('has-brush');
  button?.setAttribute('aria-pressed', 'true');
  page.addEventListener('pointerup', give);
  page.addEventListener('keyup', late);
  page.addEventListener('keydown', press);
  editor.focus();
  tell(t('Now mark the text that shall look the same.'));
};
