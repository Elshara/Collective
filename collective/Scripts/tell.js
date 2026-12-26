// Shows a short message at the bottom of the page, with a way to take back what has been done.
//
//     tell('Deleted', { undo: 25 })    tell('Published', { address: '/posts/25' })    tell('Changed', { offer: ['Keep it', work] })
import icon from './icon.js';
import load from './load.js';
import make from './make.js';
import refresh from './refresh.js';
import room from './room.js';
import t from './t.js';

export default function tell(message, { undo = null, address = '', title = '', bad = false, offer = null } = {}) {
  if (!message) return;
  let toasts = room().querySelector(':scope > .toasts');
  if (!toasts) room().append(toasts = make('div', { class: 'toasts', role: 'status', 'aria-live': 'polite' }));
  const end = () => toast.remove();
  const toast = make('div', { class: bad ? 'toast is-bad' : 'toast', role: bad ? 'alert' : null }, icon(bad ? 'circle-alert' : 'circle-check'), make('span', { class: 'grow' }, message),
    undo && make('button', { type: 'button', onclick: async () => {
      end();
      const body = new FormData();
      body.append('step', undo);
      const answer = await load('/do/undo', { body });
      tell(answer.message ?? answer.error, { bad: !answer.ok });
      refresh();
    } }, t('Undo')),
    offer && make('button', { type: 'button', onclick: () => { end(); offer[1](); } }, offer[0]),
    address && make('a', { href: address }, title || t('Have a look')),
    make('button', { type: 'button', class: 'plain', 'aria-label': t('Close'), onclick: end }, icon('close')));
  toasts.append(toast);
  while (toasts.children.length > 3) toasts.firstElementChild.remove();
  let clock;
  const wait = () => { clock = setTimeout(end, bad || undo || offer ? 12000 : 6000); };
  toast.addEventListener('pointerenter', () => clearTimeout(clock));
  toast.addEventListener('focusin', () => clearTimeout(clock));
  toast.addEventListener('pointerleave', wait);
  wait();
}
