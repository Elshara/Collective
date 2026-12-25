/**
 * Tests in a real browser what only scripts can do: the editor, menus and uploads.
 *
 *   node test/site/browser.js --url=http://localhost:8080 --owner=E-MAIL --password=PASSWORD [--only=editor,…] [--show]
 *
 * Needs Playwright (npm install playwright), but nothing of it is needed for running a network. The network must be a
 * test network with at least the content that test/site/run.php makes.
 */
'use strict';
const {chromium} = require('playwright');
const options = Object.fromEntries(process.argv.slice(2).map((argument) => { const [name, ...value] = argument.replace(/^--/, '').split('='); return [name, value.join('=') || true]; }));
const site = String(options.url || 'http://localhost:8080').replace(/\/$/, '');
let checks = 0;
const failures = [];

function ok(condition, what) { checks++; if (! condition) { failures.push(what); console.log('  FAILED  ' + what); } }
function same(expected, actual, what) { ok(expected === actual, what + '\n          expected ' + JSON.stringify(expected) + '\n          got      ' + JSON.stringify(actual)); }

const PICTURE = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAYAAACNMs+9AAAAFUlEQVR42mNkYPhfz0AEYBxVSF+FABJADq/2qfDTAAAAAElFTkSuQmCC', 'base64');

/** Does something that leads to another page, and waits for that page. */
async function leave(page, action) { await Promise.all([page.waitForNavigation({waitUntil: 'load'}), action()]); }

/** The tests by name. Each gets a page on which the owner is signed in. */
const tests = {

    async editor(page) {
        await page.goto(site + '/main/index/index');
        await page.goto(site + '/forum/topic/new');
        const text = page.locator('.xg_editor_text'), field = page.locator('textarea[data-editor]');
        await text.waitFor();
        const tool = (name) => page.locator('.xg_editor_tools [data-tool=' + name + ']').click();
        const value = () => field.inputValue();

        // Every text of the past must survive being opened and stored
        const texts = [
            'One line', 'Two\nlines', 'A paragraph\n\nAnother one', 'Three\n\n\nbreaks', 'With <b>bold</b> and <i>italic</i> words\nand a <a href="https://example.com/?a=1&amp;b=2">link</a>',
            '<ul><li>One</li><li>Two</li></ul>\nAfter the list', 'Before\n<blockquote>A quotation</blockquote>\nafter', '<h3>Heading</h3>\nText', 'a &lt;b&gt; &amp; c',
            '<iframe src="https://www.youtube.com/embed/abc" width="425" height="350"></iframe>', 'Look:\n<object width="1"><param name="movie" value="https://x.example/y"></object>\nNice'
        ];
        for (const old of texts) {
            const now = await page.evaluate((stored) => { const root = document.createElement('div'); root.append(window.xgEditor.read(stored, false)); return window.xgEditor.write(root, false); }, old);
            same(old, now, 'a stored text stays as it was');
        }
        for (const old of ['<p>One</p>\n<p>Two</p>', '<h2>Title</h2>\n<p>Text with <strong>bold</strong><br>and a second line</p>', '<table><tbody><tr><td>1</td></tr></tbody></table>']) {
            const now = await page.evaluate((stored) => { const root = document.createElement('div'); root.append(window.xgEditor.read(stored, true)); return window.xgEditor.write(root, true); }, old);
            same(old, now, 'a stored note stays as it was');
        }
        same('a<b>c</b>', await page.evaluate(() => { const root = document.createElement('div'); root.append(window.xgEditor.read('a<b>c</b><script>window.bad = 1</' + 'script>', false)); root.querySelectorAll('.xg_editor_island').forEach((e) => e.remove()); return window.xgEditor.write(root, false); }), 'scripts are kept out of the text');
        same(undefined, await page.evaluate(() => window.bad), 'scripts in a text do not run in the editor');

        // Writing
        await text.click();
        await page.keyboard.type('Hello ');
        await tool('bold');
        await page.keyboard.type('garden');
        await tool('bold');
        await page.keyboard.type(' friends');
        ok(/^Hello <(b|strong)>garden<\/\1> friends$/.test(await value()), 'bold text: ' + await value());
        await page.keyboard.press('Enter');
        await page.keyboard.type('Second');
        await page.keyboard.press('Shift+Enter');
        await page.keyboard.type('line');
        ok((await value()).endsWith(' friends\n\nSecond\nline'), 'paragraphs and line breaks: ' + JSON.stringify(await value()));
        await page.keyboard.press('Enter');
        await tool('bullets');
        await page.keyboard.type('apples');
        await page.keyboard.press('Enter');
        await page.keyboard.type('pears');
        ok(/<ul><li>apples<\/li><li>pears<\/li><\/ul>$/.test(await value()), 'a list: ' + JSON.stringify(await value()));
        await page.keyboard.press('Enter');
        await page.keyboard.press('Enter');
        await page.keyboard.type('See ');
        await page.keyboard.press('Control+k');
        await page.keyboard.type('example.com/roses');
        await page.keyboard.press('Enter');
        ok((await value()).includes('<a href="https://example.com/roses">https://example.com/roses</a>'), 'a link: ' + JSON.stringify(await value()));

        // Pictures
        await tool('image');
        await page.locator('.xg_editor_panel input[type=file]').setInputFiles({name: 'rose.png', mimeType: 'image/png', buffer: PICTURE});
        await page.locator('.xg_editor_panel [data-name=alt]').fill('A red "rose"');
        await page.locator('.xg_editor_panel .button-primary').click();
        await page.locator('.xg_editor_text img').waitFor({timeout: 10000}).catch(() => {});
        ok(/<img src="[^"]+" alt="A red &quot;rose&quot;" width="10" height="10">/.test(await value()), 'an uploaded picture: ' + JSON.stringify(await value()));
        ok(await page.evaluate(() => { const image = document.querySelector('.xg_editor_text img'); return image && image.decode().then(() => image.naturalWidth > 0, () => false); }), 'the uploaded picture can be shown');

        // Video by its address
        await tool('embed');
        await page.locator('.xg_editor_panel textarea').fill('https://www.youtube.com/watch?v=dQw4w9WgXcQ');
        await page.locator('.xg_editor_panel .button-primary').click();
        ok(await page.locator('.xg_editor_island').count() === 1, 'a video is shown as one piece');

        // The source
        await tool('source');
        ok(await field.isVisible(), 'the HTML can be seen');
        await field.fill('Changed <i>here</i>');
        await tool('source');
        same('Changed here', (await text.innerText()).trim(), 'changes of the HTML are taken over');

        // Checks before sending
        await page.locator('input[name=title]').fill('Written in the editor');
        await field.evaluate((element) => { element.editor.settings.maxLength = 5; });
        await page.locator('#add_topic_form [type=submit]').last().click();
        ok(await page.locator('.xg_editor.is-wrong').count() === 1 && page.url().includes('/topic/new'), 'texts that are too long are not sent');
        await field.evaluate((element) => { element.editor.settings.maxLength = 50000; });
        await leave(page, () => page.locator('#add_topic_form [type=submit]').last().click());
        ok(/\/forum\/\d+-written-in-the-editor$/.test(page.url()), 'the discussion is there: ' + page.url());
        ok(await page.locator('.xg_user_generated i, .description i, .discussion i').filter({hasText: 'here'}).count() > 0, 'the text is shown with its formatting');

        // Replies, also with a quotation
        const reply = page.locator('textarea[data-editor][data-quote-target]');
        await page.locator('.xg_editor_text').last().click();
        await page.keyboard.type('An answer with <signs> & spaces');
        same('An answer with &lt;signs&gt; &amp; spaces', await reply.inputValue(), 'signs of HTML are text');
        await leave(page, () => reply.evaluate((element) => element.form.requestSubmit()));
        ok(await page.getByText('An answer with <signs> & spaces').first().isVisible(), 'the reply is shown');
        await page.locator('a[data-quote]').first().click();
        ok(/<blockquote>An answer with &lt;signs&gt; &amp; spaces<\/blockquote>/.test(await reply.inputValue()), 'a reply starts with the quotation: ' + await reply.inputValue());
        await page.keyboard.type('I agree');
        await leave(page, () => reply.evaluate((element) => element.form.requestSubmit()));
        ok(await page.locator('blockquote:visible', {hasText: 'An answer with'}).count() === 1 && await page.getByText('I agree').first().isVisible(), 'the reply with the quotation is shown');
    }
};

(async () => {
    const browser = await chromium.launch({headless: ! options.show});
    const context = await browser.newContext({viewport: {width: 1280, height: 900}});
    const page = await context.newPage(), problems = [];
    page.on('pageerror', (error) => problems.push('script error on ' + page.url() + ': ' + error.message));
    page.on('dialog', (dialog) => dialog.accept());
    page.setDefaultTimeout(10000);
    await page.goto(site + '/sign-in');
    await page.fill('input[name=emailAddress]', String(options.owner));
    await page.fill('input[name=password]', String(options.password));
    await leave(page, () => page.locator('form[action*=doSignIn] [type=submit]').click());
    for (const [name, test] of Object.entries(tests)) {
        if (options.only && ! String(options.only).split(',').includes(name)) { continue; }
        const start = Date.now(), before = failures.length;
        try { await test(page, context); } catch (error) { ok(false, name + ' stopped: ' + error.message.split('\n').slice(0, 4).join(' | ')); }
        while (problems.length) { ok(false, problems.shift()); }
        console.log((failures.length > before ? 'FAILED ' : 'ok     ') + name.padEnd(14) + ((Date.now() - start) / 1000).toFixed(1) + ' s');
    }
    await browser.close();
    console.log('\n' + checks + ' checks, ' + failures.length + ' failed');
    process.exit(failures.length ? 1 : 0);
})();
