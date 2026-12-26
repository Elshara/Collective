// Finds tiles on a page with many of them while somebody types.
export default function sieve(box) {
  const input = box.querySelector('input[type=search]');
  input.addEventListener('input', () => {
    const words = input.value.toLowerCase().split(/\s+/).filter(Boolean);
    for (const group of box.querySelectorAll('[data-sieved=group]')) {
      let isEmpty = true;
      for (const one of group.querySelectorAll('[data-sieved=one]')) { one.hidden = !words.every(word => one.textContent.toLowerCase().includes(word)); isEmpty &&= one.hidden; }
      group.hidden = isEmpty;
    }
  });
  input.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); box.querySelector('[data-sieved=one]:not([hidden]) a')?.click(); } });
}
