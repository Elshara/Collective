// Returns a text in the language of the page.
//
//     t('{n} marked', { n: 3 })    // "3 markiert"
const language = document.documentElement.lang || 'en';
const version = import.meta.url.match(/\/([0-9a-f]{8})\//)?.[1] ?? '';
let texts = {};
if (!/^en\b/.test(language)) {
  try { texts = await (await fetch(`/part/texts/${language}?${version}`)).json(); } catch { /* without the texts, everything still works in English */ }
}

export default function t(text, values = {}) {
  return (texts[text] ?? text).replace(/\{(\w+)\}/g, (all, name) => values[name] ?? all);
}
