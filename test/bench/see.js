// node see.js [--as=ada|owner] [--phone] [--dark] [--full] [--no-js] name=path ... : takes pictures of pages into $BENCH/shots, and says what the browser complains about
const { chromium, devices } = require('playwright');
const S = (process.env.BENCH || '/tmp/collective-bench') + '/';
(async () => {
  const flags = {}, pages = [];
  for (const one of process.argv.slice(2)) { const m = one.match(/^--([\w-]+)(?:=(.*))?$/); if (m) flags[m[1]] = m[2] ?? true; else pages.push(one); }
  const browser = await chromium.launch();
  const context = await browser.newContext({ ...(flags.phone ? devices['iPhone 13'] : { viewport: { width: +(flags.width || 1280), height: 900 }, deviceScaleFactor: 1 }), colorScheme: flags.dark ? 'dark' : 'light', javaScriptEnabled: !flags['no-js'], locale: 'en-US' });
  const base = process.env.BASE || 'http://localhost:8084';
  if (flags.as) {
    const email = flags.as === 'owner' ? 'owner@example.com' : flags.as + '@example.com';
    const reply = await context.request.post(base + '/do/sign_in', { form: { _form: '1', name: email, password: flags.as === 'owner' ? 'correct horse' : 'violets and roses' }, headers: { Origin: base, Accept: 'application/json' } });
    if (!reply.ok()) console.log('sign in:', reply.status(), (await reply.text()).slice(0, 300));
  }
  const page = await context.newPage();
  let found = [];
  page.on('console', m => { if (['error', 'warning'].includes(m.type())) found.push(m.type() + ': ' + m.text().slice(0, 200)); });
  page.on('pageerror', e => found.push('script: ' + e.message.slice(0, 300)));
  page.on('response', r => { if (r.status() >= 400) found.push(r.status() + ' ' + r.url().replace(base, '')); });
  for (const one of pages) {
    const at = one.indexOf('='), name = one.slice(0, at), path = one.slice(at + 1);
    found = [];
    const start = Date.now();
    const reply = await page.goto(base + path, { waitUntil: 'load' });
    await page.waitForTimeout(+(flags.wait || 250));
    const wide = await page.evaluate(() => { const w = document.documentElement.clientWidth; return document.documentElement.scrollWidth > w ? [...document.querySelectorAll('body *')].filter(e => e.getBoundingClientRect().right > w + 1).slice(0, 4).map(e => e.tagName + '.' + e.className + ' ' + Math.round(e.getBoundingClientRect().right)) : null; });
    await page.screenshot({ path: `${S}shots/${name}.png`, fullPage: !!flags.full });
    console.log(name, reply.status(), Date.now() - start + 'ms', (await page.title()), wide ? 'TOO WIDE ' + JSON.stringify(wide) : '', found.length ? '\n  ' + [...new Set(found)].slice(0, 8).join('\n  ') : '');
  }
  await browser.close();
})();
