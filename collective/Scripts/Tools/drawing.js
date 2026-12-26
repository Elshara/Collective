// A sheet to draw on with the finger, a pen or the mouse. The drawing is kept as lines, so it stays sharp and can be changed.
import change from '../Editor/change.js';
import icon from '../icon.js';
import insert from '../Editor/insert.js';
import make from '../make.js';
import dress from '../Editor/dress.js';
import open from '../open.js';
import t from '../t.js';

const space = 'http://www.w3.org/2000/svg';
const [wide, high] = [800, 500];

export default editor => {
  const piece = editor.chosen?.matches?.('.object-svg') ? editor.chosen : null;
  const sheet = document.createElementNS(space, 'svg');
  sheet.setAttribute('viewBox', `0 0 ${wide} ${high}`);
  sheet.setAttribute('class', 'drawing-sheet');
  if (piece) { const template = document.createElement('template'); template.innerHTML = piece.dataset.keeps; const old = template.content.querySelector('svg'); if (old?.getAttribute('viewBox')) sheet.setAttribute('viewBox', old.getAttribute('viewBox')); sheet.append(...(old?.childNodes ?? [])); }
  const name = make('input', { type: 'text', maxlength: 500, value: piece?.getAttribute('aria-label') ?? '', placeholder: t('What does it show?'), 'aria-label': t('What does it show?') });
  let [colour, width, kind] = ['#1f2328', 4, 'pen'];
  const gone = [];
  let line = null;
  let points = [];
  const at = event => { const place = sheet.getScreenCTM().inverse(); const point = new DOMPoint(event.clientX, event.clientY).matrixTransform(place); return [Math.round(point.x * 10) / 10, Math.round(point.y * 10) / 10]; };
  // Curves through the middle of two points look smoother than straight lines
  const path = all => { if (all.length < 3) return `M${all[0].join(' ')}L${(all[1] ?? [all[0][0] + 0.1, all[0][1]]).join(' ')}`; let text = `M${all[0].join(' ')}`; for (let n = 1; n < all.length - 1; n++) text += `Q${all[n].join(' ')} ${Math.round((all[n][0] + all[n + 1][0]) * 5) / 10} ${Math.round((all[n][1] + all[n + 1][1]) * 5) / 10}`; return `${text}L${all.at(-1).join(' ')}`; };
  const wipe = event => { const one = document.elementFromPoint(event.clientX, event.clientY); if (one && sheet.contains(one) && one !== sheet) { gone.length = 0; one.remove(); } };
  sheet.addEventListener('pointerdown', event => {
    event.preventDefault();
    sheet.setPointerCapture(event.pointerId);
    if (kind === 'eraser') { wipe(event); return; }
    points = [at(event)];
    const shape = { line: 'line', box: 'rect', round: 'ellipse' }[kind] ?? 'path';
    line = document.createElementNS(space, shape);
    for (const [key, value] of Object.entries({ fill: 'none', stroke: colour, 'stroke-width': width, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', opacity: kind === 'marker' ? 0.4 : null })) if (value !== null) line.setAttribute(key, value);
    if (kind === 'marker') line.setAttribute('stroke-width', width * 4);
    if (shape === 'path') line.setAttribute('d', path(points));
    sheet.append(line);
    gone.length = 0;
  });
  sheet.addEventListener('pointermove', event => {
    if (kind === 'eraser') { if (event.buttons) wipe(event); return; }
    if (!line) return;
    for (const one of event.getCoalescedEvents?.() ?? [event]) { const next = at(one); const last = points.at(-1); if (Math.hypot(next[0] - last[0], next[1] - last[1]) > 1.5) points.push(next); }
    const [[x, y], [a, b]] = [points[0], points.at(-1)];
    const set = values => { for (const [key, value] of Object.entries(values)) line.setAttribute(key, Math.round(value * 10) / 10); };
    if (kind === 'line') set({ x1: x, y1: y, x2: a, y2: b }); else if (kind === 'box') set({ x: Math.min(x, a), y: Math.min(y, b), width: Math.abs(a - x), height: Math.abs(b - y), rx: 6 }); else if (kind === 'round') set({ cx: (x + a) / 2, cy: (y + b) / 2, rx: Math.abs(a - x) / 2, ry: Math.abs(b - y) / 2 }); else line.setAttribute('d', path(points));
  });
  const end = () => { line = null; };
  sheet.addEventListener('pointerup', end);
  sheet.addEventListener('pointercancel', end);
  const kinds = [['pen', 'pencil', t('Pen')], ['marker', 'highlighter', t('Highlighter')], ['line', 'minus', t('Straight line')], ['box', 'square', t('Rectangle')], ['round', 'circle', t('Circle')], ['eraser', 'clear-format', t('Eraser')]].map(([id, sign, title]) => make('button', { type: 'button', class: 'editor-tool', 'aria-label': title, title, 'aria-pressed': id === kind ? 'true' : 'false', onclick: event => { kind = id; for (const one of kinds) one.setAttribute('aria-pressed', one === event.currentTarget ? 'true' : 'false'); } }, icon(sign)));
  const undo = make('button', { type: 'button', class: 'editor-tool', 'aria-label': t('Undo'), title: t('Undo'), onclick: () => { const last = sheet.lastElementChild; if (last) { gone.push(last); last.remove(); } } }, icon('undo'));
  const redo = make('button', { type: 'button', class: 'editor-tool', 'aria-label': t('Redo'), title: t('Redo'), onclick: () => { if (gone.length) sheet.append(gone.pop()); } }, icon('redo'));
  const finish = () => {
    if (!sheet.childElementCount) { dialog.close(); return; }
    // Only as large as what has been drawn
    const box = sheet.getBBox();
    const edge = 12;
    const kept = sheet.cloneNode(true);
    kept.removeAttribute('class');
    const size = [box.x - edge, box.y - edge, box.width + 2 * edge, box.height + 2 * edge].map(Math.round);
    kept.setAttribute('viewBox', size.join(' '));
    kept.setAttribute('width', size[2]);
    kept.setAttribute('height', size[3]);
    kept.setAttribute('role', 'img');
    kept.setAttribute('aria-label', name.value.trim() || t('Drawing'));
    dialog.close();
    change(editor, () => { if (piece?.isConnected) { const template = document.createElement('template'); template.innerHTML = kept.outerHTML; dress(editor, template.content); piece.replaceWith(template.content); editor.chosen = null; } else insert(editor, `<figure>${kept.outerHTML}</figure>`); });
  };
  const dialog = open(make('div', { class: 'drawing' }, make('h2', {}, t('Drawing')), make('div', { class: 'row' }, kinds, make('input', { type: 'color', value: colour, 'aria-label': t('Colour'), title: t('Colour'), oninput: event => { colour = event.target.value; } }), make('label', { class: 'slider' }, t('Thickness'), make('input', { type: 'range', min: 1, max: 24, value: width, oninput: event => { width = Number(event.target.value); } })), undo, redo), sheet, name, make('div', { class: 'buttons' }, make('button', { type: 'button', class: 'main-button', onclick: finish }, piece ? t('Change') : t('Insert')), make('button', { type: 'button', 'data-closes': true }, t('Cancel')))), { look: 'dialog-wide', ended: () => editor.focus() });
};
