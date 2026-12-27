#!/usr/bin/env node
/**
 * Tries the editor in a real browser:
 *
 *   node test/editor.js               everything
 *   node test/editor.js mark list     only these functions or tools
 *
 * 1. The examples in the comments of Scripts/Editor/*.js and Scripts/Tools/*.js:
 *        mark('strong'): <p>He[ll]o</p>  →  <p>He<strong>[ll]</strong>o</p>
 *    [ and ] stand around what is marked, [] is the caret.
 * 2. What the tools say about themselves in Tools/*.php under "try".
 * 3. Typing, pasting, undoing: test/editor/*.js, each a function that gets the page.
 *
 * It needs no web server: the files come from the disk, the answers of the server from test/tools.php.
 */
const { execFileSync } = require('child_process');
const { chromium } = require('playwright');
const fs = require('fs');
const os = require('os');
const path = require('path');

const root = path.dirname(__dirname);
const wanted = process.argv.slice(2);
const isWanted = name => !wanted.length || wanted.includes(name);
const php = (...values) => execFileSync('php', [path.join(__dirname, 'tools.php'), ...values], { encoding: 'utf8', maxBuffer: 5e7 });
const types = { '.js': 'text/javascript', '.css': 'text/css', '.svg': 'image/svg+xml' };
const answers = new Map();

const examples = folder => fs.readdirSync(path.join(root, 'collective/Scripts', folder)).filter(file => file.endsWith('.js')).flatMap(file => {
  const name = file.slice(0, -3);
  return isWanted(name) ? fs.readFileSync(path.join(root, 'collective/Scripts', folder, file), 'utf8').split('\n').flatMap(line => {
    const found = line.match(/^\/\/ {5}(\w+)(?:\((.*?)\))?: (.*\S)  →  (.*)$/);
    return found && found[1] === name ? [{ folder, name, values: found[2] ?? '', before: found[3], after: found[4] }] : [];
  }) : [];
});

(async () => {
  const [tools, tries] = [php('tools'), JSON.parse(php('try'))];
  const browser = await chromium.launch();
  const context = await browser.newContext({ locale: 'en', viewport: { width: 1000, height: 900 } });
  const page = await context.newPage();
  const problems = [];
  let checks = 0;
  const check = (what, got, expected) => { checks++; if (got !== expected) problems.push(`FAILED ${what}\n         expected: ${expected}\n         but got:  ${got}`); };
  page.on('pageerror', error => problems.push(`ERROR ${error.stack.split('\n').slice(0, 3).join(' ')}`));
  page.on('console', message => { if (message.type() === 'error') problems.push(`CONSOLE ${message.text()}`); });
  await page.route('http://editor.test/**', async route => {
    const address = new URL(route.request().url());
    const file = path.join(root, address.pathname);
    if (address.pathname === '/') return route.fulfill({ contentType: 'text/html', body: `<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">${['base', 'forms', 'prose'].map(name => `<link rel="stylesheet" href="/collective/Look/${name}.css">`).join('')}</head><body><main id="main"><form action="/do/publish" method="post"><label for="text">Text</label><div class="editor" data-size="large" data-files="yes" data-largest="50000000" data-part="1000000"><textarea id="text" name="text" maxlength="100000"></textarea><div class="editor-format"><select name="text_format"><option>auto</option><option selected>html</option><option>markdown</option><option>bbcode</option><option>plain</option></select></div></div><button>Send</button></form></main></body></html>` });
    if (address.pathname === '/part/tools') return route.fulfill({ contentType: 'application/json', body: tools });
    if (address.pathname.startsWith('/part/')) {
      // The answer of the real page, asked on the command line
      const sent = {};
      const body = route.request().postDataBuffer()?.toString('utf8') ?? '';
      for (const found of body.matchAll(/name="([^"]+)"\r\n\r\n([\s\S]*?)\r\n--/g)) sent[found[1]] = found[2];
      const key = address.pathname + JSON.stringify(sent);
      if (!answers.has(key)) {
        const kept = path.join(os.tmpdir(), `collective-editor-${process.pid}.json`);
        fs.writeFileSync(kept, JSON.stringify(sent));
        answers.set(key, php('ask', address.pathname, kept));
        fs.unlinkSync(kept);
      }
      const text = answers.get(key);
      return route.fulfill({ contentType: text.startsWith('{') || text.startsWith('[') ? 'application/json' : 'text/html', body: text });
    }
    if (/\.(png|jpg)$/.test(address.pathname)) return route.fulfill({ contentType: 'image/gif', body: Buffer.from('R0lGODlhAQABAAAAACw=', 'base64') });
    if (fs.existsSync(file) && address.pathname.startsWith('/collective/')) return route.fulfill({ contentType: types[path.extname(file)] ?? 'text/plain', body: fs.readFileSync(file) });
    return route.fulfill({ status: 404, body: '' });
  });
  const open = async () => {
    await page.goto('http://editor.test/');
    await page.evaluate(async () => {
      const from = '/collective/Scripts/';
      const start = (await import(`${from}Editor/start.js`)).default;
      const box = document.querySelector('.editor');
      const editor = window.editor = await start(box, box.querySelector('textarea'));
      const choose = (await import(`${from}Editor/choose.js`)).default;
      const remember = (await import(`${from}Editor/remember.js`)).default;
      // Fills the page and puts the caret where the brackets are
      window.fill = html => {
        editor.page.innerHTML = html.replaceAll('\\n', '\n');
        const walker = document.createTreeWalker(editor.page, NodeFilter.SHOW_TEXT);
        const nodes = [];
        while (walker.nextNode()) nodes.push(walker.currentNode);
        const isPoint = nodes.some(node => node.data.includes('[]'));
        const cut = (node, at, length) => { node.deleteData(at, length); if (!node.data) { const place = [node.parentNode, [...node.parentNode.childNodes].indexOf(node)]; node.remove(); return place; } return [node, at]; };
        let start, end;
        if (isPoint) { const node = nodes.findLast(one => one.data.includes('[]')); start = end = cut(node, node.data.lastIndexOf('[]'), 2); } else {
          const last = nodes.findLast(one => one.data.includes(']'));
          const first = nodes.find(one => one.data.includes('['));
          if (first && last) {
            const at = last.data.lastIndexOf(']');
            last.deleteData(at, 1);
            const from = first.data.indexOf('[');
            first.deleteData(from, 1);
            start = [first, from];
            end = [last, first === last ? at - 1 : at];
          }
        }
        editor.chosen = null;
        editor.past = { states: [], at: -1, kind: '', time: 0 };
        if (start) choose(editor, start[0], start[1], end[0], end[1]);
        remember(editor);
      };
      // Returns the page with brackets
      window.read = () => {
        const chosen = getSelection();
        const now = chosen.rangeCount && editor.page.contains(chosen.anchorNode) ? chosen.getRangeAt(0).cloneRange() : null;
        const sign = (range, text) => { const node = document.createTextNode(text); range.insertNode(node); return node; };
        const added = [];
        if (now) { if (now.collapsed) added.push(sign(now, '[]')); else { const end = now.cloneRange(); end.collapse(false); const first = now.cloneRange(); first.collapse(true); added.push(sign(end, ']'), sign(first, '[')); } }
        const html = editor.page.innerHTML.replaceAll('\u200b', '').replaceAll('\n', '\\n');
        for (const node of added) node.remove();
        editor.page.normalize();
        return html;
      };
      window.run = async (folder, name, values) => {
        const work = (await import(`${from}${folder}/${name}.js`)).default;
        const tidy = (await import(`${from}Editor/tidy.js`)).default;
        const result = await (folder === 'Tools' ? work(editor, null, ...values) : work(editor, ...values));
        if (folder !== 'Tools') tidy(editor);
        return result;
      };
      window.use = (await import(`${from}Editor/use.js`)).default;
    });
  };
  await open();
  for (const { folder, name, values, before, after } of [...examples('Editor'), ...examples('Tools')]) {
    const what = `${folder}/${name}(${values}): ${before}`;
    try {
      const got = await page.evaluate(async ([folder, name, values, before]) => { fill(before); await run(folder, name, (0, eval)(`[${values}]`)); return read(); }, [folder, name, values, before]);
      check(what, got, after);
    } catch (error) { checks++; problems.push(`FAILED ${what}\n         ${error.message.split('\n').slice(0, 4).join('\n         ')}`); }
  }
  for (const [name, all] of Object.entries(tries)) {
    if (!isWanted(name)) continue;
    for (const [before, after] of Object.entries(all)) {
      try { check(`${name}: ${before}`, await page.evaluate(async ([name, before]) => { fill(before); await use(editor, name); return read(); }, [name, before]), after); } catch (error) { checks++; problems.push(`FAILED ${name}: ${before}\n         ${error.message.split('\n').slice(0, 4).join('\n         ')}`); }
    }
  }
  const more = path.join(__dirname, 'editor');
  for (const file of fs.existsSync(more) ? fs.readdirSync(more).sort() : []) {
    if (!isWanted(file.slice(0, -3))) continue;
    await open();
    await require(path.join(more, file))({ page, check, open, set: html => page.evaluate(html => fill(html), html), get: () => page.evaluate(() => read()) });
  }
  await browser.close();
  console.log([...new Set(problems)].join('\n'));
  console.log(`${checks} checks, ${problems.length} failures`);
  process.exit(problems.length ? 1 : 0);
})();
