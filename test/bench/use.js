// node use.js [--as=ada] [--phone] [--mac] [--dark] [--width=N] 'steps…' : uses a page as people do. Steps: go:/path  click:selector  type:selector=text  fill:  choose:selector=value  press:Key  wait:ms  shot:name  text:selector  count:selector  eval:expression  drag:a >> b  url:
const { chromium, devices } = require('playwright');
const S = (process.env.BENCH || '/tmp/collective-bench') + '/';
(async () => {
  const flags = {}, steps = [];
  for (const one of process.argv.slice(2)) { const m = one.match(/^--([\w-]+)(?:=(.*))?$/); if (m) flags[m[1]] = m[2] ?? true; else steps.push(one); }
  const browser = await chromium.launch();
  const context = await browser.newContext({ ...(flags.phone ? devices['iPhone 13'] : { viewport: { width: +(flags.width || 1280), height: +(flags.height || 900) }, deviceScaleFactor: 1 }), colorScheme: flags.dark ? 'dark' : 'light', locale: 'en-US', javaScriptEnabled: !flags['no-js'], permissions: ['clipboard-read', 'clipboard-write'] });
  const base = process.env.BASE || 'http://localhost:8084';
  if (flags.as) { const r = await context.request.post(base + '/do/sign_in', { form: { _form: '1', name: flags.as === 'owner' ? 'owner@example.com' : flags.as + '@example.com', password: flags.as === 'owner' ? 'correct horse' : 'violets and roses' }, headers: { Origin: base, Accept: 'application/json' } }); if (!r.ok()) console.log('sign in', r.status(), (await r.text()).slice(0, 200)); }
  if (flags.mac) await context.addInitScript(() => Object.defineProperty(navigator, 'platform', { get: () => 'MacIntel' })); // for keys that are different there
  const page = await context.newPage(); if (flags['no-js']) { delete flags.as; }
  page.setDefaultTimeout(6000);
  page.on('console', m => { if (['error', 'warning'].includes(m.type())) console.log('  ' + m.type() + ': ' + m.text().slice(0, 240)); });
  page.on('pageerror', e => console.log('  script: ' + e.message.slice(0, 300)));
  page.on('response', r => { if (r.status() >= 400) console.log('  ' + r.status() + ' ' + r.request().method() + ' ' + r.url().replace(base, '')); });
  page.on('dialog', d => { console.log('  dialog: ' + d.message()); d.accept(); });
  for (const step of steps) {
    const at = step.indexOf(':'), what = step.slice(0, at), rest = step.slice(at + 1);
    try {
      if (what === 'go') { await page.goto(base + rest, { waitUntil: 'load' }); await page.waitForTimeout(300); }
      else if (what === 'click') { await page.locator(rest).first().click(); await page.waitForTimeout(350); }
      else if (what === 'type') { const e = rest.lastIndexOf('='); await page.locator(rest.slice(0, e)).first().click(); await page.keyboard.type(rest.slice(e + 1), { delay: 5 }); await page.waitForTimeout(350); }
      else if (what === 'fill') { const e = rest.lastIndexOf('='); await page.locator(rest.slice(0, e)).first().fill(rest.slice(e + 1)); await page.waitForTimeout(250); }
      else if (what === 'choose') { const e = rest.lastIndexOf('='); await page.locator(rest.slice(0, e)).first().selectOption(rest.slice(e + 1)); await page.waitForTimeout(500); }
      else if (what === 'file') { const e = rest.lastIndexOf('='); await page.locator(rest.slice(0, e)).first().setInputFiles(rest.slice(e + 1).split(',')); await page.waitForTimeout(900); }
      else if (what === 'drag') { const [a, b] = rest.split(' >> '); const from = await page.locator(a).first().boundingBox(), to = await page.locator(b).first().boundingBox(); const x = from.x + from.width / 2, y = from.y + from.height / 2; await page.mouse.move(x, y); await page.mouse.down(); await page.mouse.move(x + 12, y + 8, { steps: 4 }); await page.mouse.move(to.x + to.width * .8, to.y + to.height * .7, { steps: 14 }); await page.waitForTimeout(80); await page.mouse.up(); await page.waitForTimeout(900); }
      else if (what === 'hover') { await page.locator(rest).first().hover(); await page.waitForTimeout(250); }
      else if (what === 'press') { await page.keyboard.press(rest); await page.waitForTimeout(250); }
      else if (what === 'wait') await page.waitForTimeout(+rest);
      else if (what === 'shot') await page.screenshot({ path: `${S}shots/${rest}.png`, fullPage: !!flags.full });
      else if (what === 'text') console.log(rest, '=>', (await page.locator(rest).allInnerTexts()).slice(0, 5).map(x => x.slice(0, 300)));
      else if (what === 'count') console.log(rest, '=>', await page.locator(rest).count());
      else if (what === 'eval') console.log('=>', JSON.stringify(await page.evaluate(rest))?.slice(0, 1500));
      else if (what === 'url') console.log('at', page.url());
    } catch (e) { console.log('FAILED ' + step + ': ' + e.message.split('\n')[0]); await page.screenshot({ path: `${S}shots/failed.png` }); break; }
  }
  await browser.close();
})();
