// Looks into a video or a sound before it is sent: how long it is, how large, and one picture of it that is not all black.
//
//     const { seconds, width, height, picture } = await glance(file)
import make from './make.js';

const LARGEST = 1280;

export default async function glance(file) {
  const [type] = file.type.split('/');
  if (type !== 'video' && type !== 'audio') return {};
  const player = make(type, { preload: 'auto', muted: true, playsinline: true });
  const address = URL.createObjectURL(file);
  const until = (name, begin) => new Promise((resolve, reject) => {
    const give = setTimeout(() => reject(new Error(name)), 6000);
    player.addEventListener(name, () => { clearTimeout(give); resolve(); }, { once: true });
    player.addEventListener('error', () => { clearTimeout(give); reject(new Error('This browser cannot play it')); }, { once: true });
    begin();
  });
  const found = {};
  try {
    await until('loadedmetadata', () => { player.muted = true; player.src = address; });
    // What a browser has recorded itself does not say how long it is, until somebody goes to its end
    if (player.duration === Infinity) await until('durationchange', () => { player.currentTime = 1e7; });
    if (Number.isFinite(player.duration)) found.seconds = Math.round(player.duration * 100) / 100;
    if (type === 'audio' || !player.videoWidth) return found;
    Object.assign(found, { width: player.videoWidth, height: player.videoHeight });
    const scale = Math.min(1, LARGEST / Math.max(player.videoWidth, player.videoHeight));
    const canvas = make('canvas', { width: Math.round(player.videoWidth * scale), height: Math.round(player.videoHeight * scale) });
    const pen = canvas.getContext('2d', { willReadFrequently: true });
    for (const place of [0.1, 0.3, 0.6, 0]) {
      await until('seeked', () => { player.currentTime = Math.max(0.01, (found.seconds ?? 0) * place); });
      pen.drawImage(player, 0, 0, canvas.width, canvas.height);
      // Many films begin in the dark. A picture is good if its brightest and its darkest places are far enough apart
      const dots = pen.getImageData(0, 0, canvas.width, canvas.height).data;
      let [least, most] = [255, 0];
      for (let n = 0; n < dots.length; n += 4 * 97) { const light = (dots[n] * 3 + dots[n + 1] * 6 + dots[n + 2]) / 10; least = Math.min(least, light); most = Math.max(most, light); }
      if (most - least > 40) break;
    }
    const picture = await new Promise(resolve => { canvas.toBlob(resolve, 'image/jpeg', 0.85); });
    if (picture) found.picture = new File([picture], `${file.name.replace(/\.\w+$/, '')}.jpg`, { type: 'image/jpeg' });
    return found;
  } catch { return found; } finally {
    player.removeAttribute('src');
    player.load();
    URL.revokeObjectURL(address);
  }
}
