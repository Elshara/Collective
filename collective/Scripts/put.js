// Shows the answer to an action in the page. Returns whether there was anything to change.
//
//     put({ parts: { '[data-doings="25"]': '<div …>' }, gone: [26], shown: '<article …>' }, form)
import stay from './stay.js';
import wake from './wake.js';

export default function put(answer, form = null) {
  let hasChanged = false;
  const parse = html => { const part = document.createElement('template'); part.innerHTML = html; return part.content; };
  for (const [where, html] of Object.entries(answer.parts ?? {})) {
    for (const old of document.querySelectorAll(where)) {
      const hadFocus = old.contains(document.activeElement) ? [...old.querySelectorAll('a, button')].indexOf(document.activeElement) : -1;
      const fresh = parse(html).firstElementChild;
      old.replaceWith(fresh);
      wake(fresh);
      if (hadFocus >= 0) fresh.querySelectorAll('a, button')[hadFocus]?.focus();
      hasChanged = true;
    }
  }
  for (const id of answer.gone ?? []) {
    for (const old of document.querySelectorAll(`[data-idea="${id}"]`)) {
      const whole = old.parentElement.matches('li') ? old.parentElement : old;
      whole.classList.add('is-leaving');
      setTimeout(() => { const list = whole.parentElement; if (!list) return; const back = stay(list); whole.remove(); back(list); }, 220);
      hasChanged = true;
    }
  }
  if (answer.shown && form?.dataset.puts) {
    const into = document.querySelector(form.dataset.puts);
    if (!into) return hasChanged;
    const isRow = answer.shown.startsWith('<li');
    let list = into.matches('ol, ul, [data-items]') ? into : into.querySelector(':scope > ol, :scope > ul, [data-items]');
    if (!list) { list = document.createElement(isRow ? 'ol' : 'div'); list.className = 'talk'; list.dataset.items = ''; into.append(list); }
    const fresh = parse(answer.shown).firstElementChild;
    if (isRow) list.append(fresh); else list.prepend(fresh);
    wake(fresh);
    fresh.classList.add('is-new');
    fresh.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
    setTimeout(() => fresh.classList.remove('is-new'), 2500);
    hasChanged = true;
  }
  return hasChanged;
}
