// Sends an address to somebody with the means of the device; where there are none, it is copied.
import copy from './copy.js';

export default function send(button) {
  button.hidden = false;
  if (!navigator.share) { button.dataset.text = button.dataset.address; copy(button); return; }
  button.addEventListener('click', () => navigator.share({ title: button.dataset.title, url: button.dataset.address }).catch(() => {}));
}
