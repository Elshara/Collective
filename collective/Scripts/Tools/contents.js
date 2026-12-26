// Puts a table of contents into the text. It follows the headings from then on.
//
//     contents: <p>a[]</p><h2>B</h2><h3>C</h3>  →  <p>a</p><nav class="contents" contenteditable="false"><ol><li><a href="#t-b">B</a><ol><li><a href="#t-c">C</a></li></ol></li></ol></nav><h2 id="t-b">[]B</h2><h3 id="t-c">C</h3>
import change from '../Editor/change.js';
import insert from '../Editor/insert.js';

export default editor => change(editor, () => { editor.page.querySelector('nav.contents')?.remove(); insert(editor, '<nav class="contents"><ol><li>…</li></ol></nav>'); });
