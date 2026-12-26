// Reads the text aloud, or what is marked, and shows where it is. The same tool again stops it.
import make from '../make.js';
import range from '../Editor/range.js';
import t from '../t.js';
import tell from '../tell.js';

export default (editor, button) => {
  const { speechSynthesis: voice } = window;
  if (!voice) { tell(t('This browser cannot read aloud.'), { bad: true }); return; }
  const end = () => { button?.setAttribute('aria-pressed', 'false'); if (window.Highlight) CSS.highlights.delete('editor-here'); };
  if (voice.speaking) { voice.cancel(); end(); return; }
  const now = editor.mode === 'rich' ? range(editor) : null;
  const blocks = [...(editor.mode === 'rich' ? editor.page : make('div', {}, make('p', {}, editor.area.value))).querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, td, th, dt, dd, pre, summary, figcaption')].filter(one => one.textContent.trim() && !one.querySelector('p, li') && (!now || now.collapsed || now.intersectsNode(one)));
  if (!blocks.length) return;
  button?.setAttribute('aria-pressed', 'true');
  blocks.forEach((block, n) => {
    const words = new SpeechSynthesisUtterance(block.textContent.replace(/\u200b/g, ''));
    words.lang = block.closest('[lang]')?.lang || document.documentElement.lang || 'en';
    words.onstart = () => { if (!window.Highlight || !block.isConnected) return; const place = document.createRange(); place.selectNodeContents(block); CSS.highlights.set('editor-here', new Highlight(place)); block.scrollIntoView({ block: 'nearest' }); };
    if (n === blocks.length - 1) words.onend = end;
    voice.speak(words);
  });
};
