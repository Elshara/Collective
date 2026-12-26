// Changes the writing direction of the paragraph.
//
//     direction: <p>a[]</p>  →  <p dir="rtl">a[]</p>
//     direction: <p dir="rtl">a[]</p>  →  <p>a[]</p>
import blocks from '../Editor/blocks.js';
import change from '../Editor/change.js';

export default editor => change(editor, () => {
  const usual = getComputedStyle(editor.page).direction;
  for (const one of blocks(editor)) { const to = getComputedStyle(one).direction === 'rtl' ? 'ltr' : 'rtl'; if (to === usual) one.removeAttribute('dir'); else one.dir = to; }
});
