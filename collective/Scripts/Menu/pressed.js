// Returns how the keys are called that somebody has just pressed together, in the way in which they are written in the program: ['Alt+Shift+G']. With Alt, Ctrl or
// Shift, many keyboards write another sign with the same key: then there are two names, the one of the key itself and the one of the sign.
//
//     pressed(event).includes('Alt+Shift+G')
export default function pressed(event) {
  const { key, code, ctrlKey, altKey, shiftKey } = event;
  if (event.metaKey || event.getModifierState?.('AltGraph')) return [];
  const isPlain = !ctrlKey && !altKey;
  const own = code?.match(/^(?:Key|Digit)(.)$/)?.[1];
  const isNamed = /^F\d+$/.test(key);
  // By itself, a sign is what it is: a question mark needs Shift on many keyboards, and none on others
  if (isPlain && !isNamed) return [key.length === 1 ? key.toUpperCase() : key];
  const before = [ctrlKey && 'Ctrl', altKey && 'Alt', shiftKey && 'Shift'].filter(Boolean);
  return [...new Set([own, isNamed || key.length > 1 ? key : key.toUpperCase()].filter(Boolean))].map(one => [...before, one].join('+'));
}
