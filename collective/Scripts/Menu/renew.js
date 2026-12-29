// Renews what stands around the page when something in it is different now: the titles of the menus, the toolbars below them, and the foot. The keyboard stays where it is.
//
//     renew(page)    page: the same page once more, as it has just come from the server
import stay from '../stay.js';
import wake from '../wake.js';

export default function renew(page) {
  const swap = (old, fresh) => {
    const back = stay(old);
    old.dispatchEvent(new Event('leaves')); // what it has set up beyond itself is over
    old.replaceWith(document.adoptNode(fresh));
    wake(fresh);
    back(fresh);
  };
  const [bar, freshBar] = [document.querySelector('.menu-bar'), page.querySelector('.menu-bar')];
  if (bar && freshBar) {
    if (bar.dataset.is !== freshBar.dataset.is) swap(bar, freshBar);
    else {
      const [rows, fresh] = [bar, freshBar].map(one => one.querySelector('.toolbars'));
      if (rows && fresh && rows.dataset.is !== fresh.dataset.is) swap(rows, fresh);
    }
  }
  const [foot, freshFoot] = [document, page].map(one => one.querySelector('body > .foot'));
  if (foot && freshFoot) { if (foot.dataset.is !== freshFoot.dataset.is) swap(foot, freshFoot); } else if (foot) foot.remove(); else if (freshFoot) { document.querySelector('.toasts')?.before(document.adoptNode(freshFoot)); wake(freshFoot); }
}
