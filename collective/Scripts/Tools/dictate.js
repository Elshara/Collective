// Writes what somebody says. The browser listens; some send the sound to their maker for that.
import t from '../t.js';
import tell from '../tell.js';
import write from '../Editor/write.js';

export default (editor, button) => {
  const Listener = window.SpeechRecognition ?? window.webkitSpeechRecognition;
  if (editor.listener) { editor.listener.stop(); return; }
  if (!Listener) { tell(t('This browser cannot write what you say. The keyboard of your phone or computer often can.'), { bad: true }); return; }
  const listener = new Listener();
  listener.lang = editor.page.closest('[lang]')?.lang || navigator.language;
  listener.continuous = true;
  listener.interimResults = true;
  listener.onresult = event => {
    let waiting = '';
    for (const result of [...event.results].slice(event.resultIndex)) { if (result.isFinal) write(editor, `${result[0].transcript.trim()} `); else waiting += result[0].transcript; }
    editor.line.say(waiting ? `… ${waiting}` : t('I am listening.'));
  };
  listener.onerror = event => { if (event.error !== 'no-speech' && event.error !== 'aborted') tell(t('The browser does not allow it, or there is no such device.'), { bad: true }); };
  listener.onend = () => { editor.listener = null; button?.setAttribute('aria-pressed', 'false'); editor.line.say(''); };
  editor.listener = listener;
  button?.setAttribute('aria-pressed', 'true');
  editor.focus();
  editor.line.say(t('I am listening.'));
  listener.start();
};
