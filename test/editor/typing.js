// Signs that become formatting, Enter, Delete and Tab, as somebody types them.
module.exports = async ({ page, check, set, get }) => {
  const type = async (what, keys, expected, before = '<p>[]<br></p>') => {
    await set(before);
    for (const key of keys) { if (key.length > 1 && /^([A-Z][a-zA-Z]+|(Shift|Control|Alt)\+.+)$/.test(key)) await page.keyboard.press(key); else await page.keyboard.type(key); }
    check(`typing ${what}`, await get(), expected);
  };
  await type('a heading', ['## Roses'], '<h2>Roses[]</h2>');
  await type('a list', ['- a', 'Enter', 'b'], '<ul><li>a</li><li>b[]</li></ul>');
  await type('the end of a list', ['1. a', 'Enter', 'Enter', 'b'], '<ol><li>a</li></ol><p>b[]</p>');
  await type('a list in a list', ['- a', 'Enter', 'Tab', 'b'], '<ul><li>a<ul><li>b[]</li></ul></li></ul>');
  await type('a list in a list and back', ['- a', 'Enter', 'Tab', 'b', 'Enter', 'Shift+Tab', 'c'], '<ul><li>a<ul><li>b</li></ul></li><li>c[]</li></ul>');
  await type('a quotation', ['> x'], '<blockquote><p>x[]</p></blockquote>');
  await type('bold and code', ['a **b** and `c` d'], '<p>a <strong>b</strong> and <code>c</code> d[]</p>');
  await type('a link in Markdown', ['[x](/y) z'], '<p><a href="/y">x</a> z[]</p>');
  await type('a line', ['---', 'Enter', 'x'], '<hr><p>x[]</p>');
  await type('a second paragraph', ['a', 'Enter', 'b'], '<p>a</p><p>b[]</p>');
  await type('a new line', ['a', 'Shift+Enter', 'b'], '<p>a<br>b[]</p>');
  await type('Backspace at the beginning', ['Backspace'], '<p>a[]b</p>', '<p>a</p><p>[]b</p>');
  await type('Backspace after a heading', ['Backspace'], '<p>[]b</p>', '<h2>[]b</h2>');
  await type('Backspace in a list', ['Backspace'], '<p>[]a</p>', '<ul><li>[]a</li></ul>');
  await type('Delete at the end', ['Delete'], '<p>a[]b</p>', '<p>a[]</p><p>b</p>');
  await type('over something marked', ['x'], '<p>ax[]d</p>', '<p>a[b</p><p>c]d</p>');
  await type('Enter in a heading', ['Enter', 'x'], '<h2>a</h2><p>x[]</p>', '<h2>a[]</h2>');
  await type('Enter in the middle', ['Enter'], '<p>a</p><p>[]b</p>', '<p>a[]b</p>');
  await type('Tab in a table', ['Tab', 'x'], '<table><tbody><tr><td>a</td><td>x[]</td></tr></tbody></table>', '<table><tbody><tr><td>[]a</td><td>b</td></tr></tbody></table>');
  await type('Tab in the last cell', ['Tab', 'x'], '<table><tbody><tr><td>a</td><td>b</td></tr><tr><td>x[]</td><td><br></td></tr></tbody></table>', '<table><tbody><tr><td>a</td><td>[]b</td></tr></tbody></table>');
  await type('a code block', ['```', 'Enter', 'x = 1;', 'Enter', 'y'], '<pre><code>x = 1;\\ny[]</code></pre>');
  await type('keys for bold', ['Control+b', 'x', 'Control+b', 'y'], '<p>a<strong>x</strong>y[]</p>', '<p>a[]</p>');
  await type('keys for a heading', ['Control+Alt+2'], '<h2>a[]</h2>', '<p>a[]</p>');
  await type('a word with stars that is no formatting', ['2 * 3 * 4'], '<p>2 * 3 * 4[]</p>');
};
