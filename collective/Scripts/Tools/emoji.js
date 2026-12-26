// Emoji in groups, found by words, in the colour of skin that somebody has chosen before.
import emoji from '../Editor/emoji.js';
import signs from '../Editor/signs.js';
import t from '../t.js';

const kept = 'editor skin';

export default (editor, button) => {
  let skin = '';
  try { skin = localStorage.getItem(kept) ?? ''; } catch { /* private window */ }
  // Only people and hands can have another colour
  const canChange = one => /^\p{Emoji_Modifier_Base}\ufe0f?$/u.test(one.sign);
  signs(editor, button, { title: t('Emoji'), groups: emoji, find: words => emoji(words, 80), kept: 'editor emoji', dress: one => (skin && canChange(one) ? one.sign.replace('\ufe0f', '') + skin : one.sign) });
  const panel = document.querySelector('.signs-panel:popover-open');
  const tones = ['', '\u{1f3fb}', '\u{1f3fc}', '\u{1f3fd}', '\u{1f3fe}', '\u{1f3ff}'];
  const box = document.createElement('div');
  box.className = 'signs-tones';
  box.setAttribute('role', 'group');
  box.setAttribute('aria-label', t('Colour of the skin'));
  for (const tone of tones) {
    const one = document.createElement('button');
    one.type = 'button';
    one.className = 'sign';
    one.textContent = `✋${tone}`;
    one.setAttribute('aria-pressed', tone === skin);
    one.addEventListener('click', () => { skin = tone; try { localStorage.setItem(kept, tone); } catch { /* private window */ } for (const other of box.children) other.setAttribute('aria-pressed', other === one); panel.querySelector('input').dispatchEvent(new Event('input')); });
    box.append(one);
  }
  panel.append(box);
};
