// Shows what an address holds, without leaving the page: in the menu, below its buttons, or in the dialog from which somebody has asked for it. What cannot be
// shown there is opened as a page.
//
//     await show('/do/edit?about=25', { from: link })
import load from './load.js';
import panel from './panel.js';

export default async function show(address, { from = null, ...look } = {}) {
  const url = new URL(address, location.href);
  url.searchParams.set('part', '1');
  let html;
  try { html = await load(url, { as: 'text' }); } catch (error) {
    if (!error.html || error.status === 404) { if (error.message !== 'Signed out') location.href = address; return null; }
    html = error.html;
  }
  // What belongs to a new version needs its looks and scripts: then it comes as a page
  if (document.body.dataset.isOld) { location.href = address; return null; }
  const dialog = from?.closest('dialog');
  if (dialog?.fill) { dialog.fill(html); return dialog; }
  return panel(html, { from, address, isDeeper: !!panel.now && !!from?.closest('.panel'), ...look });
}
