// Shows at the tools what is true where the caret is: which are on, which kind of paragraph this is, which more tools fit.
//
//     show(editor)
import isEmpty from './isEmpty.js';
import isOn from './isOn.js';
import near from './near.js';
import range from './range.js';

export default function show(editor) {
  if (editor.isShowing) return;
  editor.isShowing = true;
  requestAnimationFrame(() => {
    editor.isShowing = false;
    const { bar, line, page, past, tools } = editor;
    const isRich = editor.mode === 'rich';
    const node = isRich ? range(editor).startContainer : null;
    for (const button of bar.querySelectorAll('[data-tool]')) {
      const tool = tools[button.dataset.tool];
      if (!tool) continue;
      const canBe = isRich || tool.everywhere || tool.signs || tool.asks || tool.puts;
      button.hidden = !canBe;
      if (button.dataset.tool === 'undo') button.disabled = isRich && past.at < 1 && !editor.typing;
      if (button.dataset.tool === 'redo') button.disabled = isRich && past.at >= past.states.length - 1;
      if (!isRich || (tool.needs && tool.asks) || !(tool.mark || tool.list || tool.block || tool.around || tool.style || tool.line || tool.is)) { button.removeAttribute('aria-pressed'); continue; }
      const is = isOn(editor, tool, node);
      button.setAttribute('aria-pressed', is ? 'true' : 'false');
      if (tool.pick === 'colour') button.style.setProperty('--picked', typeof is === 'string' ? is : 'transparent');
    }
    const kind = bar.querySelector('.editor-kind');
    if (kind) {
      kind.hidden = !isRich;
      const name = isRich ? Object.keys(tools).find(one => tools[one].block && one !== 'paragraph' && isOn(editor, tools[one], node)) ?? 'paragraph' : 'paragraph';
      kind.firstElementChild.textContent = tools[name]?.title ?? '';
    }
    if (isRich) {
      page.classList.toggle('is-empty', page.childElementCount === 1 && page.firstElementChild.localName === 'p' && isEmpty(page));
      near(editor, node);
    }
    line.show();
  });
}
