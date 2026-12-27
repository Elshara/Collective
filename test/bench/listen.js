// node listen.js /path … : prints what the browser tells a screen reader about a page
const { chromium } = require('playwright');
(async () => {
  const browser = await chromium.launch();
  const page = await (await browser.newContext({ viewport: { width: 1200, height: 900 } })).newPage();
  for (const address of process.argv.slice(2)) {
    await page.goto((process.env.BASE || 'http://localhost:8084') + address);
    await page.waitForTimeout(600);
    console.log('=== ' + address);
    console.log(await page.locator('body').ariaSnapshot());
  }
  await browser.close();
})();
