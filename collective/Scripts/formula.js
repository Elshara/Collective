// Shows the result of a formula while the fields in it are filled in. The server calculates, so that the result is the same everywhere.
import load from './load.js';

export default function formula(output) {
  const form = output.closest('form');
  let clock;
  let asked = 0;
  form?.addEventListener('input', () => {
    clearTimeout(clock);
    clock = setTimeout(async () => {
      const mine = ++asked;
      const body = new FormData();
      body.append('formula', output.dataset.formula);
      for (const [name, value] of new FormData(form)) if (typeof value === 'string' && output.dataset.formula.includes(name.split('[')[0])) body.append(`values[${name.split('[')[0]}]`, value);
      try { const answer = await load('/part/formula', { body, isQuiet: true }); if (mine === asked) output.textContent = answer.result ?? ''; } catch { /* the result comes after saving */ }
    }, 250);
  });
}
