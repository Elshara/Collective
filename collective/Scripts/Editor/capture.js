// Records with the microphone, the camera or the screen, or takes a photo; one can listen to it, do it again, or put it in.
//
//     capture(editor, 'sound')    capture(editor, 'video')    capture(editor, 'screen')    capture(editor, 'photo')
import icon from '../icon.js';
import make from '../make.js';
import open from '../open.js';
import t from '../t.js';
import take from './take.js';

const titles = { sound: 'Record sound', video: 'Record a video', screen: 'Record the screen', photo: 'Take a photo' };

export default async function capture(editor, kind) {
  let stream = null;
  let recorder = null;
  let file = null;
  let clock = null;
  let seconds = 0;
  const isScreen = kind === 'screen';
  const isSound = kind === 'sound';
  const view = isSound ? make('canvas', { width: 600, height: 90, class: 'capture-wave', role: 'img', 'aria-label': t('How loud it is') }) : make('video', { autoplay: true, playsinline: true, class: 'capture-view' });
  view.muted = true;
  const time = make('output', { class: 'capture-time' }, '0:00');
  const note = make('p', { class: 'quiet', role: 'status' });
  const stop = () => { clearInterval(clock); if (recorder?.state !== 'inactive') recorder?.stop(); for (const track of stream?.getTracks() ?? []) track.stop(); stream = null; };
  const button = (sign, title, work, look = null) => make('button', { type: 'button', class: look, onclick: work }, icon(sign), title);
  const row = make('div', { class: 'buttons' });
  const dialog = open(make('div', { class: 'capture' }, make('h2', {}, t(titles[kind])), view, kind === 'photo' ? null : time, note, row), { ended: () => { stop(); if (view.src) URL.revokeObjectURL(view.src); editor.focus(); } });
  const offer = (...buttons) => { row.replaceChildren(...buttons.filter(Boolean)); row.firstElementChild?.focus(); };
  const finish = () => { dialog.close(); take(editor, [file]); };
  const keep = blob => {
    const type = blob.type.split(';')[0];
    const end = { 'audio/webm': 'webm', 'audio/mp4': 'm4a', 'audio/ogg': 'ogg', 'video/webm': 'webm', 'video/mp4': 'mp4', 'image/jpeg': 'jpg', 'image/png': 'png' }[type] ?? type.split('/')[1];
    file = new File([blob], `${t(titles[kind]).toLowerCase().replace(/\s+/g, '-')}-${new Date().toISOString().slice(0, 16).replace(/[:T]/g, '-')}.${end}`, { type });
    const address = URL.createObjectURL(blob);
    const made = kind === 'photo' ? make('img', { src: address, alt: t('Your photo'), class: 'capture-view' }) : make(isSound ? 'audio' : 'video', { src: address, controls: true, class: isSound ? null : 'capture-view' });
    dialog.querySelector('.capture-view, .capture-wave, audio').replaceWith(made);
    offer(button('check', t('Put it into the text'), finish, 'main-button'), button('rotate-ccw', t('Do it again'), () => { made.replaceWith(view); begin(); }));
  };
  const record = () => {
    const parts = [];
    const type = (isSound ? ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg'] : ['video/mp4;codecs=avc1.42E01E,mp4a.40.2', 'video/webm;codecs=vp9,opus', 'video/webm']).find(one => MediaRecorder.isTypeSupported(one));
    recorder = new MediaRecorder(stream, type ? { mimeType: type } : {});
    recorder.ondataavailable = event => { if (event.data.size) parts.push(event.data); };
    recorder.onstop = () => { clearInterval(clock); for (const track of stream?.getTracks() ?? []) track.stop(); if (dialog.isConnected) keep(new Blob(parts, { type: recorder.mimeType })); };
    recorder.start(1000);
    seconds = 0;
    const tick = () => { if (recorder.state === 'recording') seconds++; time.textContent = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`; };
    clock = setInterval(tick, 1000);
    const pause = button('pause', t('Pause'), () => { const is = recorder.state === 'recording'; if (is) recorder.pause(); else recorder.resume(); pause.replaceChildren(icon(is ? 'play' : 'pause'), is ? t('Go on') : t('Pause')); });
    offer(button('circle-stop', t('Finish'), () => recorder.stop(), 'main-button'), pause);
    for (const track of stream.getVideoTracks()) track.addEventListener('ended', () => { if (recorder.state !== 'inactive') recorder.stop(); });
  };
  const shoot = () => { const picture = make('canvas', { width: view.videoWidth, height: view.videoHeight }); picture.getContext('2d').drawImage(view, 0, 0); picture.toBlob(blob => { for (const track of stream?.getTracks() ?? []) track.stop(); keep(blob); }, 'image/jpeg', 0.92); };
  const draw = () => {
    const sound = new AudioContext();
    const meter = sound.createAnalyser();
    meter.fftSize = 512;
    sound.createMediaStreamSource(stream).connect(meter);
    const values = new Uint8Array(meter.frequencyBinCount);
    const pen = view.getContext('2d');
    const loud = [];
    const paint = () => {
      if (!stream || !view.isConnected) { sound.close(); return; }
      meter.getByteTimeDomainData(values);
      loud.push(Math.max(...values.map(one => Math.abs(one - 128))) / 128);
      if (loud.length > 120) loud.shift();
      pen.clearRect(0, 0, view.width, view.height);
      pen.fillStyle = getComputedStyle(view).color;
      loud.forEach((one, n) => { const high = Math.max(2, one * view.height); pen.fillRect(n * 5, (view.height - high) / 2, 3, high); });
      requestAnimationFrame(paint);
    };
    paint();
  };
  async function begin() {
    note.textContent = t('Your browser asks whether this page may do that.');
    offer();
    try {
      const { mediaDevices } = navigator;
      if (isScreen) {
        stream = await mediaDevices.getDisplayMedia({ video: true, audio: true });
        // The voice of the person who explains something comes along, if they want
        if (!stream.getAudioTracks().length) try { for (const track of (await mediaDevices.getUserMedia({ audio: true })).getTracks()) stream.addTrack(track); } catch { /* without a voice, then */ }
      } else stream = await mediaDevices.getUserMedia({ audio: kind !== 'photo', video: isSound ? false : { facingMode: kind === 'photo' ? 'environment' : 'user', width: { ideal: 1920 } } });
    } catch { note.textContent = !navigator.mediaDevices ? t('This only works on pages with https://.') : t('The browser does not allow it, or there is no such device.'); offer(button('rotate-ccw', t('Try again'), begin)); return; }
    if (!dialog.isConnected) { stop(); return; }
    note.textContent = '';
    if (isSound) draw(); else view.srcObject = stream;
    offer(kind === 'photo' ? button('camera', t('Take the photo'), shoot, 'main-button') : button('circle-dot', t('Begin'), record, 'main-button'));
  }
  begin();
}
