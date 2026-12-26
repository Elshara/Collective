// A list with tick boxes: marks many at once (also from one to another with Shift) and asks what to do with them in a dialog.
import load from './load.js';
import open from './open.js';
import t from './t.js';
import tell from './tell.js';

export default function bulk(form) {
  const boxes = () => [...form.querySelectorAll('input[name="about[]"]')];
  const all = form.querySelector('[data-marks]');
  const count = form.querySelector('[data-marked]');
  const every = form.querySelector('input[name=all]');
  const usual = count.textContent;
  let last = null;
  const show = () => {
    const marked = boxes().filter(box => box.checked).length;
    all.checked = marked > 0 && marked === boxes().length;
    all.indeterminate = marked > 0 && !all.checked;
    count.textContent = marked ? count.dataset.marked.replace('{n}', marked) : usual;
    form.classList.toggle('has-marked', marked > 0 || !!every?.checked);
  };
  all.addEventListener('change', () => { for (const box of boxes()) box.checked = all.checked; show(); });
  form.addEventListener('click', event => {
    if (event.target.name !== 'about[]') return;
    const list = boxes();
    if (event.shiftKey && last?.isConnected) {
      const [from, to] = [list.indexOf(last), list.indexOf(event.target)].sort((a, b) => a - b);
      for (const box of list.slice(from, to + 1)) box.checked = event.target.checked;
    }
    last = event.target;
    show();
  });
  every?.addEventListener('change', show);
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (!every?.checked && !boxes().some(box => box.checked)) { tell(t('Mark something first.'), { bad: true }); return; }
    const query = new URLSearchParams(new FormData(form));
    if (!every?.checked) query.delete('view');
    query.append('part', '1');
    try { open(await load(`/do?${query}`, { as: 'text' })); } catch (error) { if (error.html) open(error.html); }
  });
  show();
}
