// Switches notices on this device on and off.
import load from './load.js';
import refresh from './refresh.js';
import t from './t.js';
import tell from './tell.js';
import worker from './worker.js';

export default async function push(box) {
  const button = box.querySelector('button.main-button');
  const note = box.querySelector('.note');
  const say = text => { note.hidden = !text; note.querySelector('span').textContent = text; };
  const isApple = /iPhone|iPad/.test(navigator.userAgent);
  if (!('PushManager' in window) || !navigator.serviceWorker) { say(isApple ? t('On the iPhone and iPad, add the network to the Home Screen first and open it from there.') : t('This browser cannot show notices.')); return; }
  if (Notification.permission === 'denied') { say(t('You have forbidden notices from here. The browser lets you change it in the settings of this website, next to the address.')); return; }
  const registration = await worker();
  if (!registration) { say(t('This browser cannot show notices.')); return; }
  let subscription = await registration.pushManager.getSubscription();
  // The browser knows of notices, but the server has forgotten this device, or the other way round
  if (subscription && !box.dataset.on) { await subscription.unsubscribe(); subscription = null; }
  button.querySelector('span').textContent = subscription ? t('No longer on this device') : t('Tell me on this device');
  button.classList.toggle('main-button', !subscription);
  button.hidden = false;
  button.addEventListener('click', async () => {
    button.setAttribute('aria-busy', 'true');
    try {
      if (subscription) {
        await subscription.unsubscribe();
        await load('/do/remove_device', { body: new FormData() });
      } else {
        if (await Notification.requestPermission() !== 'granted') { say(t('Without your permission, the browser shows nothing.')); return; }
        const bytes = Uint8Array.from(atob(box.dataset.key.replace(/-/g, '+').replace(/_/g, '/')), sign => sign.charCodeAt(0));
        await navigator.serviceWorker.ready;
        const { endpoint, keys } = (await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes })).toJSON();
        const body = new FormData();
        for (const [name, value] of Object.entries({ endpoint, ...keys })) body.set(name, value);
        const answer = await load('/do/add_device', { body });
        if (!answer.ok) { say(answer.error ?? answer.message); return; }
        tell(answer.message);
      }
      await refresh();
    } catch (error) { say(t('The browser could not switch it on: {problem}', { problem: error.message })); }
    finally { button.removeAttribute('aria-busy'); }
  });
}
