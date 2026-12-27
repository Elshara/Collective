// Shows pieces such as videos and programs as they look for readers. The server knows how; it is asked once for all of them.
//
//     appear(editor)
import load from '../load.js';

export default async function appear(editor) {
  const waiting = [...editor.page.querySelectorAll('[data-waits]')];
  if (!waiting.length) return;
  for (const one of waiting) delete one.dataset.waits;
  const body = new FormData();
  body.append('shows', 1);
  body.append('text', waiting.map(one => `<div>${one.dataset.keeps}</div>`).join(''));
  try {
    const { text } = await load('/part/markup', { body, isQuiet: true });
    const template = document.createElement('template');
    template.innerHTML = text;
    // Rules for the look reach the page of this editor only
    for (const style of template.content.querySelectorAll('style')) style.textContent = style.textContent.replaceAll('#t-text', `#${editor.id}`);
    const sheet = template.content.querySelector('.own-look > style');
    let own = editor.room.querySelector(':scope > style');
    if (sheet) { if (!own) editor.room.prepend(own = document.createElement('style')); own.textContent = sheet.textContent; } else own?.remove();
    const rooms = [...(template.content.querySelector('.own-look') ?? template.content).querySelectorAll(':scope > div')];
    waiting.forEach((one, n) => {
      const look = rooms[n]?.firstElementChild;
      if (!look || !one.isConnected) return;
      for (const live of look.querySelectorAll('iframe, script')) live.remove();
      for (const link of [look, ...look.querySelectorAll('a')]) { link.removeAttribute('href'); link.removeAttribute('data-does'); }
      one.querySelector('.object-look').replaceChildren(look);
    });
    // Nobody has changed anything; the picture only came later
    if (editor.past.at >= 0) editor.past.states[editor.past.at].html = [...editor.page.childNodes].map(node => node.outerHTML ?? node.data);
  } catch { /* the sign and the name are enough */ }
}
