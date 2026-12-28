// The network has a new version, and this page is still from the one before. If the page has noticed that by itself and nobody is
// in the middle of something, it is opened anew at once; otherwise it says so, once.
import t from './t.js';
import tell from './tell.js';

export default function renew(isByItself = false) {
  if (document.body.dataset.isOld) return;
  document.body.dataset.isOld = '1';
  const isWriting = () => document.querySelector('form.is-touched, dialog[open], .panel, [aria-busy=true], .said.is-mine') || [...document.querySelectorAll('#main :is(textarea, [contenteditable]), #talk-words')].some(one => (one.value ?? one.innerText ?? '').trim()) || [...document.querySelectorAll('audio, video')].some(one => !one.paused);
  setTimeout(() => {
    if (isByItself && !isWriting()) { location.reload(); return; }
    tell(t('This network has a new version. This page is still from the one before.'), { ways: [{ title: t('Show the new one'), address: location.href }] });
  }, 600);
}
