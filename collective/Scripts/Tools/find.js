// Finds words in the text and replaces them, one by one or all at once.
import change from '../Editor/change.js';
import icon from '../icon.js';
import make from '../make.js';
import matches from '../Editor/matches.js';
import range from '../Editor/range.js';
import remember from '../Editor/remember.js';
import save from '../Editor/save.js';
import t from '../t.js';

export default editor => {
  const { area, box, page, room } = editor;
  const old = box.querySelector('.editor-find');
  if (old) { const field = old.querySelector('input'); field.focus(); field.select(); return; }
  const isRich = () => editor.mode === 'rich';
  const words = make('input', { type: 'search', 'aria-label': t('Find'), placeholder: t('Find'), value: (isRich() ? range(editor).toString() : area.value.slice(area.selectionStart, area.selectionEnd)).slice(0, 200) });
  const other = make('input', { type: 'text', 'aria-label': t('Replace with'), placeholder: t('Replace with') });
  const tick = title => make('input', { type: 'checkbox', 'data-title': title });
  const [isExact, isWhole, isPattern] = [tick(t('Upper and lower case matter')), tick(t('Whole words')), tick(t('Regular expression'))];
  const note = make('output', { class: 'quiet', 'aria-live': 'polite' });
  let found = [];
  let at = -1;
  const pattern = () => {
    if (!words.value) return null;
    let text = isPattern.checked ? words.value : words.value.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    if (isWhole.checked) text = `(?<![\\p{L}\\p{N}_])(?:${text})(?![\\p{L}\\p{N}_])`;
    try { return new RegExp(text, `gu${isExact.checked ? '' : 'i'}`); } catch { note.textContent = t('This is not a regular expression.'); return null; }
  };
  const paint = () => {
    if (!window.Highlight) return;
    CSS.highlights.set('editor-found', new Highlight(...(isRich() ? found : [])));
    CSS.highlights.set('editor-here', new Highlight(...(isRich() && found[at] ? [found[at]] : [])));
  };
  const look = () => {
    const wanted = pattern();
    found = wanted ? (isRich() ? matches(page, wanted) : [...area.value.matchAll(wanted)].filter(one => one[0])) : [];
    if (at >= found.length) at = found.length - 1;
    if (wanted) note.textContent = found.length ? (at >= 0 ? t('{at} of {n}', { at: at + 1, n: found.length }) : t('{n} found', { n: found.length })) : t('Nothing found.');
    else if (!words.value) note.textContent = '';
    paint();
  };
  const go = by => {
    look();
    if (!found.length) return;
    at = (at + by + found.length) % found.length;
    look();
    const one = found[at];
    if (isRich()) { const place = one.getBoundingClientRect(); const view = room.getBoundingClientRect(); if (place.top < Math.max(120, view.top) || place.bottom > Math.min(innerHeight - 40, view.bottom)) one.startContainer.parentElement.scrollIntoView({ block: 'center' }); } else { area.setSelectionRange(one.index, one.index + one[0].length); area.blur(); area.focus(); words.focus(); }
    paint();
  };
  const text = one => (isPattern.checked ? other.value.replace(/\$(\d|&)/g, (all, n) => (isRich() ? one.words : one)[n === '&' ? 0 : n] ?? '') : other.value);
  // Letters keep the formatting of the first one that they replace
  const put = one => {
    if (!isRich()) { area.setRangeText(text(one), one.index, one.index + one[0].length, 'end'); area.dispatchEvent(new Event('input', { bubbles: true })); return; }
    const { startContainer: node, startOffset: from } = one;
    const words = text(one);
    if (node === one.endContainer) node.replaceData(from, one.endOffset - from, words); else { one.deleteContents(); node.insertData(from, words); }
  };
  const replace = () => { if (at < 0) { go(1); return; } const one = found[at]; if (!one) return; if (isRich()) change(editor, () => put(one)); else put(one); at--; go(1); };
  const replaceAll = () => {
    look();
    const n = found.length;
    if (!n) return;
    if (isRich()) change(editor, () => { for (const one of [...found].reverse()) put(one); }); else { for (const one of [...found].reverse()) put(one); }
    at = -1;
    look();
    note.textContent = t('{n} replaced', { n });
  };
  const end = () => { panel.remove(); if (window.Highlight) { CSS.highlights.delete('editor-found'); CSS.highlights.delete('editor-here'); } editor.focus(); };
  const button = (sign, title, work) => make('button', { type: 'button', class: 'round plain', 'aria-label': title, title, onclick: work }, icon(sign));
  const label = field => make('label', { class: 'tick' }, field, field.dataset.title);
  const panel = make('div', { class: 'editor-find', role: 'search', 'aria-label': t('Find and replace') }, make('div', { class: 'row' }, words, button('chevron-up', t('Previous'), () => go(-1)), button('chevron-down', t('Next'), () => go(1)), note, button('close', t('Close'), end)),
    make('div', { class: 'row' }, other, make('button', { type: 'button', class: 'small-button', onclick: replace }, t('Replace')), make('button', { type: 'button', class: 'small-button', onclick: replaceAll }, t('Replace all'))), make('div', { class: 'row' }, label(isExact), label(isWhole), label(isPattern)));
  for (const field of [words, isExact, isWhole, isPattern]) field.addEventListener('input', event => { event.stopPropagation(); at = -1; look(); });
  other.addEventListener('input', event => event.stopPropagation());
  panel.addEventListener('keydown', event => {
    if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); end(); } else if (event.key === 'Enter' && event.target.matches('input')) { event.preventDefault(); if (event.target === other) replace(); else go(event.shiftKey ? -1 : 1); }
  });
  room.before(panel);
  if (isRich()) remember(editor); else save(editor, true);
  look();
  words.focus();
  words.select();
};
