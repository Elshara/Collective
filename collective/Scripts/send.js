// Sends an address to somebody with the means of the device; where there are none, it is copied.
import copy from './copy.js';

export default function send(button) {
  if (navigator.share) { button.hidden = false; button.addEventListener('click', () => navigator.share({ title: button.dataset.title, url: button.dataset.address }).catch(() => {})); return; }
  if (button.dataset.onlyWith) return; // there is a button for copying beside it
  button.hidden = false;
  button.dataset.text = button.dataset.address;
  copy(button);
}
