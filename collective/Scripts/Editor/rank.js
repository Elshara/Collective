// Finds tools by words; those whose name begins with them come first.
//
//     rank(tools, Object.keys(tools), ['bo'])[0] === 'bold'
export default function rank(tools, names, words) {
  const value = name => {
    const { about, title, words: more } = tools[name];
    const is = title.toLowerCase();
    let sum = 0;
    for (const word of words) {
      const begins = text => text.toLowerCase().split(/[\s,/]+/).some(one => one.startsWith(word));
      if (is.startsWith(word)) sum += 0; else if (begins(is)) sum += 1; else if (begins(more ?? '')) sum += 2; else if (is.includes(word)) sum += 3; else if (begins(about ?? '')) sum += 4; else return Infinity;
    }
    return sum;
  };
  return names.map(name => [value(name), name]).filter(([one]) => one < Infinity).sort((a, b) => a[0] - b[0] || tools[a[1]].bar - tools[b[1]].bar).map(([, name]) => name);
}
