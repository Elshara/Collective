// node wide.js [--as=ada] path…: what makes a page wider than the screen, at several widths; four pages at once
const { chromium } = require('playwright');
(async () => {
  const as = process.argv.find(a => a.startsWith('--as='))?.slice(5);
  const base = process.env.BASE || 'http://localhost:8084';
  const widths = [390, 320, 820, 1280];
  const paths = process.argv.slice(2).filter(a => a.startsWith('/'));
  const browser = await chromium.launch();
  const context = await browser.newContext({ viewport: { width: 390, height: 800 }, isMobile: true, hasTouch: true, deviceScaleFactor: 1 });
  if (as) { const page = await context.newPage(); await page.goto(base + '/sign-in'); await page.fill('input[name=name]', `${as}@example.com`); await page.fill('input[name=password]', as === 'owner' ? 'correct horse' : 'violets and roses'); await page.click('main button.main-button'); await page.waitForLoadState('domcontentloaded'); await page.waitForTimeout(400); await page.close(); }
  let bad = 0, seen = 0;
  await Promise.all([1, 2, 3, 4].map(async () => {
    const page = await context.newPage();
    for (let path; (path = paths.shift());) {
      const status = (await page.goto(base + path, { waitUntil: 'load' })).status(); await page.waitForTimeout(250); seen++;
      if (status >= 400) console.log(path, status);
      for (const width of widths) {
        await page.setViewportSize({ width, height: 800 }); await page.waitForTimeout(60);
        const [client, scroll, who] = await page.evaluate(() => {
          const wide = document.documentElement.clientWidth;
          const holder = one => { for (let up = one; up && up !== document.documentElement; up = getComputedStyle(up).position === 'absolute' ? up.offsetParent : up.parentElement) { if (up !== one && (getComputedStyle(up).overflowX !== 'visible')) return up; if (getComputedStyle(up).position === 'fixed') return up; } return null; };
          return [wide, document.documentElement.scrollWidth, document.documentElement.scrollWidth <= wide ? [] : [...document.querySelectorAll('body *')].filter(one => { const r = one.getBoundingClientRect(); return r.width && r.right > wide + 1 && !holder(one); }).slice(0, 5).map(one => `${one.tagName}.${typeof one.className === 'string' ? one.className : ''} ${Math.round(one.getBoundingClientRect().right)}`)];
        });
        if (scroll > client) { bad++; console.log(path, `${width}: ${scroll}`, who.join(' | ')); }
      }
    }
  }));
  console.log(`${seen} pages, ${bad} too wide`);
  await browser.close();
})();
