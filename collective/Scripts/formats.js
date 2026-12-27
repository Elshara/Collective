// "Save as …": when the list of formats is opened, those that fit best to what has been written go first.
import load from './load.js';
import t from './t.js';

export default function formats(form) {
  const list = form.querySelector('[data-formats]');
  const area = form.querySelector('[name=words]');
  const menu = form.querySelector('.save-as');
  let before = null;
  const sort = async () => {
    if (!list || !menu.open || area.value === before) return;
    before = area.value;
    try {
      const { names } = await load(`/part/formats?words=${encodeURIComponent(before.slice(0, 1500))}`, { isQuiet: true });
      const all = [...list.children];
      const at = one => { const n = names.indexOf(one.querySelector('[data-format]')?.dataset.format); return n < 0 ? 99 : n; };
      list.append(...all.map((one, n) => [at(one), n, one]).sort((a, b) => a[0] - b[0] || a[1] - b[1]).map(([, , one]) => one));
      for (const one of list.querySelectorAll('.fits')) one.remove();
      if (before.trim() && names.length) list.firstElementChild?.querySelector('b')?.after(' ', Object.assign(document.createElement('span'), { className: 'fits', textContent: t('fits best') }));
    } catch { /* the usual order is good as well */ }
  };
  menu.addEventListener('toggle', sort);
  area.addEventListener('change', sort);
}
