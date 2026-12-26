// The four ways of writing: the text comes along, also there and back again.
module.exports = async ({ page, check, set, get }) => {
  const text = '<h2>Roses</h2><p>a <strong>b</strong> <em>c</em></p><ul><li>d</li></ul><blockquote><p>e</p></blockquote>';
  const turn = to => page.evaluate(async to => { (await import('/collective/Scripts/Editor/turn.js')).default(editor, to); await new Promise(resolve => setTimeout(resolve, 500)); return editor.mode === 'rich' ? editor.page.innerHTML : editor.area.value; }, to);
  await set(`${text}<p>[]f</p>`);
  check('Markdown', await turn('markdown'), '## Roses\n\na **b** *c*\n\n- d\n\n> e\n\nf');
  check('BBCode', await turn('bbcode'), '[h2]Roses[/h2]\n\na [b]b[/b] [i]c[/i]\n\n[list]\n[*]d\n[/list]\n\n[quote]e[/quote]\n\nf');
  check('back to what it looks like', await turn('rich'), `${text}<p>f</p>`);
  const sent = await page.evaluate(() => { const data = new FormData(editor.form); return [data.get('text'), data.get('text_format')]; });
  check('what the form sends', sent.join(' | '), `${text}<p>f</p> | html`);
  await turn('markdown');
  await page.evaluate(() => { editor.area.setSelectionRange(0, 0); return use(editor, 'bold'); });
  check('a tool writes signs', await page.evaluate(() => editor.area.value.slice(0, 12)), '****## Roses');
};
