// Offers to install the network as an app where the browser allows it.
import tell from './tell.js';
import t from './t.js';

export default function install(box) {
  const button = box.querySelector('button');
  let offer = window.installOffer || null;
  const show = event => { offer = event; button.hidden = false; };
  if (offer) show(offer);
  window.addEventListener('beforeinstallprompt', event => { event.preventDefault(); show(event); });
  button.addEventListener('click', async () => { offer.prompt(); const { outcome } = await offer.userChoice; if (outcome === 'accepted') { button.hidden = true; tell(t('Installed')); } });
}
