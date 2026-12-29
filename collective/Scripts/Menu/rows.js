// Alt and F10 lead to the toolbars: to the first one, then to the next, and after the last one back to where somebody has come from. A text that is being written has a
// toolbar of its own; there, the same keys lead to that one.
//
//     rows()    → true if they have been understood
import t from '../t.js';
import tell from '../tell.js';
import where from './where.js';

let back = null;

export default function rows() {
  const all = [...document.querySelectorAll('[role=toolbar][data-toolbar]')].filter(one => one.checkVisibility?.() ?? one.offsetParent);
  const at = all.findIndex(one => one.contains(document.activeElement));
  if (at < 0) back = where();
  const next = all[at + 1];
  if (next) (next.querySelector('.tool[tabindex="0"]') ?? next.querySelector('.tool'))?.focus();
  else if (at >= 0) back?.();
  else tell(t('There is no toolbar here yet. You put one together under Build › Toolbars.'));
}
