// Shows a new look on the page while it is being chosen. It is kept only when the form is sent.
import load from './load.js';

export default function preview(box) {
  const form = box.querySelector('form');
  const style = document.head.appendChild(document.createElement('style'));
  let clock;
  let asked = 0;
  const show = () => {
    clearTimeout(clock);
    clock = setTimeout(async () => {
      const mine = ++asked;
      try { const answer = await load('/part/look', { body: new FormData(form), isQuiet: true }); if (mine === asked && answer.variables) { style.textContent = answer.variables; document.documentElement.toggleAttribute('data-tone', !!answer.tone); if (answer.tone) document.documentElement.dataset.tone = answer.tone; } } catch { /* keeps the last look */ }
    }, 120);
  };
  form.addEventListener('input', show);
  form.addEventListener('change', show);
}
