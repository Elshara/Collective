// Things from the clipboard: plain text, formatted text, addresses, cells of a spreadsheet, and copies from the editor itself.
module.exports = async ({ page, check, set, get }) => {
  const paste = async (what, { html = '', text = '' }, expected, before = '<p>[]<br></p>') => {
    await set(before);
    await page.evaluate(([html, text]) => { const data = new DataTransfer(); if (html) data.setData('text/html', html); data.setData('text/plain', text); editor.page.dispatchEvent(new ClipboardEvent('paste', { clipboardData: data, bubbles: true, cancelable: true })); }, [html, text]);
    await page.waitForTimeout(350);
    check(`pasting ${what}`, await get(), expected);
  };
  await paste('one line', { text: 'x & <y>' }, '<p>ax &amp; &lt;y&gt;[]b</p>', '<p>a[]b</p>');
  await paste('several paragraphs', { text: 'a\n\nb\nc' }, '<p>a</p><p>b<br>c[]</p>');
  await paste('formatted text', { html: '<p style="mso-x:1" class="MsoNormal">a <b>b</b><o:p></o:p></p><p>c</p>', text: 'a b\nc' }, '<p>a <b>b</b></p><p>c[]</p>');
  await paste('a script', { html: '<p>a</p><script>alert(1)</script><img src="/a.png" onerror=alert(1)>', text: 'a' }, '<p>a</p><img src="/a.png" alt="" loading="lazy" decoding="async">[]');
  await paste('an address over a word', { text: 'https://roses.example/' }, '<p>a <a href="https://roses.example/">[word]</a></p>', '<p>a [word]</p>');
  await paste('an address in a line', { text: 'https://roses.example/' }, '<p>a <a href="https://roses.example/">https://roses.example/</a>[]</p>', '<p>a []</p>');
  await paste('cells', { text: 'Name\tPrice\nEden\t12' }, '<table><thead><tr><th scope="col">Name</th><th scope="col">Price</th></tr></thead><tbody><tr><td>Eden</td><td>12</td></tr></tbody></table><p>[]<br></p>');
  await paste('Markdown', { text: '# Roses\n\n- a\n- b' }, '<h1>Roses</h1><ul><li>a</li><li>b[]</li></ul>');
  await paste('into code', { html: '<b>x</b>', text: 'if (a < b)' }, '<pre><code>if (a &lt; b)[]\\n</code></pre>', '<pre><code>[]\\n</code></pre>');
};
