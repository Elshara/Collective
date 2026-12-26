// Says how well a text can be seen on what is behind it: 1 is not at all, 21 is black on white.
//
//     contrast(element, page) < 4.5
const light = ([r, g, b]) => { const [x, y, z] = [r, g, b].map(one => { const part = one / 255; return part <= 0.04045 ? part / 12.92 : ((part + 0.055) / 1.055) ** 2.4; }); return 0.2126 * x + 0.7152 * y + 0.0722 * z; };
let pen = null;
const read = colour => {
  pen ??= document.createElement('canvas').getContext('2d', { willReadFrequently: true });
  pen.clearRect(0, 0, 1, 1);
  pen.fillStyle = colour;
  pen.fillRect(0, 0, 1, 1);
  const [r, g, b, a] = pen.getImageData(0, 0, 1, 1).data;
  return [r, g, b, a / 255];
};

export default function contrast(element, page) {
  const front = read(getComputedStyle(element).color);
  let back = [255, 255, 255];
  const layers = [];
  for (let one = element; one; one = one.parentElement) { const layer = read(getComputedStyle(one).backgroundColor); if (layer[3] > 0) layers.unshift(layer); if (layer[3] === 1) break; }
  for (const layer of layers) back = back.map((one, n) => one * (1 - layer[3]) + layer[n] * layer[3]);
  const text = back.map((one, n) => one * (1 - front[3]) + front[n] * front[3]);
  const [a, b] = [light(text), light(back)].sort((x, y) => y - x);
  return (a + 0.05) / (b + 0.05);
}
