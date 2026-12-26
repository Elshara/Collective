// Counts the words, characters, sentences and paragraphs of a text, and how long it takes to read and to speak it.
//
//     count('Hello world. How are you?').words
const words = text => {
  if (window.Intl?.Segmenter) { let n = 0; for (const part of new Intl.Segmenter(document.documentElement.lang || 'en', { granularity: 'word' }).segment(text)) if (part.isWordLike) n++; return n; }
  return (text.match(/[\p{L}\p{N}]+(?:['’.,-][\p{L}\p{N}]+)*/gu) ?? []).length;
};

export default function count(from) {
  let text = from;
  let paragraphs = 0;
  if (from instanceof Element) {
    const parts = [];
    for (const one of from.querySelectorAll('p, h1, h2, h3, h4, h5, h6, li, td, th, pre, dt, dd, summary, figcaption, caption')) if (!one.querySelector('p, li, h1, h2, h3, h4, h5, h6')) parts.push(one.textContent);
    paragraphs = parts.filter(part => part.trim()).length;
    text = parts.join('\n');
  } else { text = String(from); paragraphs = text.split(/\n\s*\n/).filter(part => part.trim()).length; }
  text = text.replace(/\u200b/g, '');
  const number = words(text);
  return { words: number, characters: [...text.replace(/\n/g, '')].length, letters: [...text.replace(/\s/g, '')].length, sentences: (text.match(/[^.!?…\n]+([.!?…]+|\n|$)/g) ?? []).filter(one => /[\p{L}\p{N}]/u.test(one)).length, paragraphs, reading: number / 230, speaking: number / 130 };
}
