// Finds the right one of many while somebody types: tiles on a page, or boxes to tick. The return key opens or ticks the first.
import make from './make.js';
import t from './t.js';

export default function sieve(box) {
  const input = box.querySelector('input[type=search]');
  const heard = make('span', { class: 'only-heard', role: 'status' });
  input.after(heard);
  input.addEventListener('input', () => {
    const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
    let found = 0;
    for (const group of box.querySelectorAll('[data-sieved=group]')) {
      let isEmpty = true;
      // What is ticked stays in sight
      for (const one of group.querySelectorAll('[data-sieved=one]')) {
        const fits = words.every(word => one.textContent.toLowerCase().includes(word));
        one.hidden = !fits && !one.querySelector(':checked');
        if (fits) found++;
        isEmpty &&= one.hidden;
      }
      group.hidden = isEmpty;
    }
    heard.textContent = words.length ? t('{n} found', { n: found }) : '';
  });
  input.addEventListener('keydown', event => {
    if (event.key !== 'Enter') return;
    event.preventDefault();
    [...box.querySelectorAll('[data-sieved=one]:not([hidden])')].find(one => !one.querySelector(':checked'))?.querySelector('a, input')?.click();
  });
}
