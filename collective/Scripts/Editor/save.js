// Writes the text into the text box of the form: soon after somebody has typed, or at once.
//
//     save(editor)    save(editor, true)
import output from './output.js';

const formats = { rich: 'html', html: 'html', markdown: 'markdown', bbcode: 'bbcode' };

export default function save(editor, isUrgent = false) {
  clearTimeout(editor.clock);
  const write = () => {
    const { area, format, mode } = editor;
    if (format.value !== formats[mode]) format.value = formats[mode];
    const text = output(editor);
    if (area.value === text) return;
    area.value = text;
    if (mode === 'rich') area.dispatchEvent(new Event('input', { bubbles: true }));
  };
  if (isUrgent) write(); else editor.clock = setTimeout(write, 250);
}
