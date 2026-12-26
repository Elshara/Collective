// Undo and redo: every step can be taken back, and the caret goes along.
module.exports = async ({ page, check, set, get }) => {
  await set('<p>a[]</p>');
  await page.keyboard.type('bc');
  await page.waitForTimeout(450);
  await page.keyboard.press('Enter');
  await page.keyboard.type('d');
  await page.waitForTimeout(450);
  const steps = [];
  for (let n = 0; n < 5; n++) { steps.push(await get()); await page.keyboard.press('Control+z'); await page.waitForTimeout(40); }
  check('undo goes back to the beginning', steps.at(-1), '<p>a[]</p>');
  check('undo goes through the steps', [...new Set(steps)].join(' | '), '<p>abc</p><p>d[]</p> | <p>abc</p><p>[]<br></p> | <p>abc[]</p> | <p>a[]</p>');
  for (let n = 0; n < 5; n++) { await page.keyboard.press('Control+y'); await page.waitForTimeout(40); }
  check('redo brings everything back', await get(), '<p>abc</p><p>d[]</p>');
  await set('<p>[a]</p>');
  await page.evaluate(() => use(editor, 'bold'));
  await page.keyboard.press('Control+z');
  await page.waitForTimeout(40);
  check('a tool can be taken back, and the text is still marked', await get(), '<p>[a]</p>');
};
