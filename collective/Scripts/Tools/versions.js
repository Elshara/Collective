// Shows what was written here before: the versions on the server, and those of this visit.
import load from '../load.js';
import make from '../make.js';
import open from '../open.js';
import step from '../Editor/step.js';
import t from '../t.js';

export default async editor => {
  const about = editor.form?.querySelector('[name=about]')?.value;
  const { at, states } = editor.past;
  const go = to => { while (editor.past.at > to && step(editor, -1)); while (editor.past.at < to && step(editor, 1)); };
  const slider = states.length > 1 ? make('input', { type: 'range', min: 0, max: states.length - 1, value: at, 'aria-label': t('Go through the steps of this visit'), oninput: () => go(Number(slider.value)) }) : null;
  const list = make('div', { class: 'editor-versions' });
  open(make('div', {}, make('h2', {}, t('Earlier versions')), make('p', { class: 'quiet' }, slider ? t('Move the slider to see the text as it was. It stays where you leave it.') : t('There are no earlier versions yet.')), slider, list), { ended: () => editor.focus() });
  if (!/^\d+$/.test(about ?? '')) return;
  try { list.innerHTML = await load(`/history/${about}?part=1`, { as: 'text' }); } catch { /* there are none, or they are not for this person */ }
};
