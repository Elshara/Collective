// Puts in what is on the clipboard. The browser asks once whether that is allowed; the keys always work.
import isMac from '../Editor/isMac.js';
import receive from '../Editor/receive.js';
import t from '../t.js';
import tell from '../tell.js';

export default async (editor, button, way = null) => {
  editor.focus();
  const keys = isMac ? '⌘V' : 'Ctrl+V';
  try {
    if (way === 'plain' || !navigator.clipboard.read) { await receive(editor, { text: await navigator.clipboard.readText(), way }); return; }
    for (const item of await navigator.clipboard.read()) {
      const read = async type => (item.types.includes(type) ? (await item.getType(type)).text() : '');
      const picture = item.types.find(type => type.startsWith('image/'));
      const html = await read('text/html');
      if (picture && !html && editor.takesFiles) { const file = new File([await item.getType(picture)], `picture.${picture.split('/')[1]}`, { type: picture }); (await import('../Editor/take.js')).default(editor, [file]); return; }
      await receive(editor, { html, text: await read('text/plain'), way });
      return;
    }
  } catch { editor.nextPaste = way; tell(t('Your browser does not allow this button to read the clipboard. Please press {keys}.', { keys })); }
};
