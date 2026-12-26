// Sends the pictures that stand inside of pasted HTML as data, and returns the HTML with their new addresses.
//
//     html = await sendPictures(editor, html)
import t from '../t.js';
import upload from '../upload.js';

export default async function sendPictures(editor, html) {
  const template = document.createElement('template');
  template.innerHTML = html;
  const { largest, part } = editor.box.dataset;
  await Promise.all([...template.content.querySelectorAll('img[src^="data:image/"]')].map(async (picture, n) => {
    const [, type, data] = picture.getAttribute('src').match(/^data:(image\/[\w.+-]+);base64,([\w+/=\s]+)$/) ?? [];
    if (!type) { picture.remove(); return; }
    editor.line.say(t('Sending pictures'));
    try {
      const bytes = Uint8Array.from(atob(data.replace(/\s+/g, '')), sign => sign.charCodeAt(0));
      const { url } = await upload(new File([bytes], `picture-${n + 1}.${type.split('/')[1].replace('jpeg', 'jpg').replace('svg+xml', 'svg')}`, { type }), { largest: Number(largest) || Infinity, part: Number(part) || 1048576 });
      picture.setAttribute('src', url);
    } catch { picture.remove(); }
  }));
  editor.line.say('');
  return template.innerHTML;
}
