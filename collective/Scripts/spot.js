// A field for a place: a button fills in where somebody is now.
import icon from './icon.js';
import make from './make.js';
import t from './t.js';
import tell from './tell.js';

export default function spot(box) {
  if (!navigator.geolocation || !isSecureContext) return;
  const find = part => box.querySelector(`[name$="[${part}]"]`);
  box.querySelector('details').append(make('button', { type: 'button', class: 'small-button', onclick: () => navigator.geolocation.getCurrentPosition(({ coords }) => {
    find('latitude').value = coords.latitude.toFixed(5);
    find('longitude').value = coords.longitude.toFixed(5);
    find('latitude').dispatchEvent(new Event('input', { bubbles: true }));
  }, () => tell(t('Your device does not say where you are.'), { bad: true }), { timeout: 15000 }) }, icon('locate'), t('Where I am now')));
}
