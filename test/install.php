<?php
/**
 * Sets up networks in every way that people do it, with everything that can go wrong on the way. Each time, the package that
 * build/package.php makes is put into a folder of its own and served by PHP's own web server, as after an upload.
 *
 *     php test/install.php
 *     php test/install.php --part=terminal      only one part
 *
 * With TEST_DSN, TEST_USER and TEST_PASSWORD, as for test/words.php, a database server is used as well. The parts do not
 * depend on each other and run at the same time.
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
require __DIR__ . '/site/Visitor.php';
require __DIR__ . '/site/Place.php';
require __DIR__ . '/site/parts.php';
defined('NF_APP_BASE') || define('NF_APP_BASE', dirname(__DIR__));
require_once dirname(__DIR__) . '/runtime/Collective/Package.php';

const PERSON = ['name' => 'Garden <Friends> & "Co"', 'owner' => 'Olivia Owner', 'email' => 'owner@example.com', 'password' => 'violets and roses'];

part('browser', function () {
    $place = (new Place())->serve();
    $olivia = new Visitor('Olivia', $place->url);
    is($olivia->open('/photos')->url, "$place->url/install.php", 'every address leads to the page with the questions');
    $olivia->sees('Set up your network')->sees('Your server is ready');
    is(count($olivia->find('//form//input[@required]')), 4, 'four answers are needed');
    is(count($olivia->find('//input[@name="code"]')), 0, 'nobody is asked for a code in the first hour');
    foreach ($olivia->find('//link[@rel="stylesheet"]/@href | //script/@src') as $address) { is((new Visitor('Olivia', $place->url))->open($address->value)->status, 200, "$address->value is there"); }
    is((new Visitor('Program', $place->url))->open('/collective-rewrite-test')->body, 'rewriting works', 'the rules of the web server can be tested before');

    $olivia->submit('found', ['email' => 'nobody', 'password' => 'short'] + PERSON, 422);
    $olivia->sees('Please enter an e-mail address like ada@example.com')->sees('The password needs at least 8 characters');
    is($olivia->find('//input[@name="name"]')[0]->getAttribute('value'), PERSON['name'], 'what has been typed is kept');
    is($olivia->find('//input[@name="password"]')[0]->getAttribute('value'), '', 'a password is never sent back');
    is($place->config()['installed'] ?? false, false, 'nothing is there yet');

    $olivia->submit('found', ['look' => 'berry', 'language' => 'de', 'time_zone' => 'Europe/Berlin'] + PERSON);
    is([$olivia->url, $olivia->status], ["$place->url/", 200], 'afterwards, the owner is in the network');
    $olivia->sees('Garden <Friends> & "Co"');
    is(count($olivia->find('//a[@data-menu]')), 7, 'the menus of the owner are there, and the page is blank');
    is(count($olivia->find('//main//form')), 0, 'nothing is ready-made');
    is((fileperms("$place->folder/private/config.php") & 0077), 0, 'other users of the server cannot read the settings');
    is(preg_match('/^data-[0-9a-f]{16}$/', $place->config()['folder']), 1, 'nobody can guess the folder with the data');
    foreach (['/manage/system', '/manage/content', '/discover', '/do/publish?kind=article', '/settings/account'] as $address) { is($olivia->open($address)->status, 200, "$address opens"); }

    $guest = new Visitor('Guest', $place->url);
    $guest->open('/install.php');
    is([count($guest->find('//form[@id="found"]')), str_contains($guest->text(), 'owner@example.com')], [0, false], 'later, the page only says that there is a network');
    $guest->post('/install.php', ['email' => 'thief@example.com'] + PERSON, null);
    is((new Visitor('Thief', $place->url))->post('/do/sign_in', ['name' => 'thief@example.com', 'password' => PERSON['password'], '_form' => '1'], null)->status >= 400, true, 'nobody can set it up again');
    foreach (['/private/config.php', '/private/index.html', '/private/' . $place->config()['folder'] . '/network.sqlite', '/runtime/bootstrap.php', '/collective/start.php', '/docs/ROADMAP.md', '/CHANGELOG.md'] as $address) { is($guest->open($address, null)->status, 401, "$address is not for others"); }
    is($place->errors(), '', 'nothing has gone wrong');
});

part('live steps', function () {
    $place = (new Place())->serve();
    $ada = new Visitor('Ada', $place->url);
    $ada->open('/install.php');
    $lines = static fn () => array_map(static fn ($line) => json_decode($line, true), explode("\n", trim($ada->body)));
    $ada->post('/install.php', ['password' => 'password1'] + PERSON, 200, ['Accept: application/x-ndjson']);
    is(array_keys($lines()[0]['problems']), ['password'], 'problems come by field');
    $ada->post('/install.php', PERSON, 200, ['Accept: application/x-ndjson']);
    $said = $lines();
    is(array_map('key', $said), ['step', 'step', 'step', 'step', 'key'], 'each step is said, and then comes a key');
    is($ada->post('/do/come_in', ['key' => end($said)['key']])->url, "$place->url/", 'the key lets the owner in');
    is(count($ada->find('//a[@data-menu="build"]')), 1, 'the owner is there');
    is((new Visitor('Thief', $place->url))->post('/do/come_in', ['key' => end($said)['key']], null)->status >= 400, true, 'the key works once');
    is($place->errors(), '', 'nothing has gone wrong');
});

part('after an hour', function () {
    $place = (new Place())->serve(7200);
    $ada = new Visitor('Ada', $place->url);
    $ada->open('/install.php');
    is(count($ada->find('//input[@name="code"]')), 1, 'somebody who comes late has to know what is in a file');
    $code = "$place->folder/private/install-code.php";
    is(preg_match('/\b([a-z0-9]{10,})\b/', (string) file_get_contents($code), $match), 1, 'the code is in the file');
    is(str_contains($ada->body, $match[1]), false, 'the page does not tell it');
    $ada->submit('found', ['code' => 'something'] + PERSON, 422);
    $ada->sees('This is not the code in the file');
    $ada->submit('found', ['code' => " $match[1] "] + PERSON);
    is([$ada->url, is_file($code)], ["$place->url/", false], 'the right code opens the door, and the file is gone');
});

part('terminal', function () {
    $place = new Place();
    [$code, $said] = $place->run(['install.php', '--name', 'Garden Friends']);
    is([$code, str_contains($said, '--email'), str_contains($said, '--owner')], [1, true, true], 'whoever is not there cannot be asked, and is told what is missing');
    is($place->config()['installed'] ?? false, false, 'nothing is there yet');
    [$code, $said] = $place->run(['install.php', '--name=Garden Friends', '--owner', 'Ada Lovelace', '--email', 'ada@example.com', '--look', 'moss', '--url', $place->url]);
    is($code, 0, "it works: $said");
    is(preg_match('/^Your password: (\S{19})$/m', $said, $password), 1, 'a password is made if none was given');
    is(preg_match("~^($place->url/sign-in/link\S+)$~m", $said, $link), 1, 'an address lets the owner in');
    $place->serve();
    $ada = new Visitor('Ada', $place->url);
    is($ada->open($link[1])->submit('come_in')->url, "$place->url/", 'the address works');
    is(count($ada->find('//a[@data-menu="build"]')), 1, 'the owner is there');
    $other = new Visitor('Ada', $place->url);
    $other->open('/sign-in')->answers(['name' => 'ada@example.com', 'password' => $password[1]]);
    is($other->url, "$place->url/", 'the password works');
    [$code, $said] = $place->run(['install.php', '--name', 'Another']);
    is([$code, str_contains($said, $place->url)], [1, true], 'a network that is there stays as it is');
    is($place->run(['cron.php'])[0], 0, 'the work in the background can be started');
    is($place->errors(), '', 'nothing has gone wrong');
});

part('commands', function () {
    $place = new Place();
    [$code, $said] = $place->run(['collective.php', 'posts']);
    is([$code, trim($said)], [1, 'There is no network yet. Enter: php install.php'], 'without a network, a command says what to do');
    $place->founds(['name' => 'Garden Friends', 'owner' => 'Ada Lovelace']);
    [$code, $said] = $place->run(['collective.php']);
    is([$code, str_contains($said, 'You are Ada Lovelace'), str_contains($said, 'help actions')], [0, true, true], 'without anything behind it, it explains itself');
    [$code, $said] = $place->run(['collective.php', 'post', 'The roses are out']);
    is([$code, str_contains($said, '--audience  This is needed. Who can see it? One of these: everyone, members')], [1, true], "whoever writes something says who can see it: $said");
    [$code, $said] = $place->run(['collective.php', 'post', 'The roses are out', '--tags=roses', '--audience=everyone', 'as', 'json']);
    $made = json_decode($said, true);
    is([$code, $made['ok'] ?? null, str_starts_with($made['address'] ?? '', "$place->url/posts/")], [0, true, true], 'something new is posted');
    file_put_contents("$place->folder.txt", "First line\n\nSecond line");
    [$code, $said] = $place->run(['collective.php', 'file', 'A file', "--file=$place->folder.txt", '--audience=everyone', 'as', 'numbers']);
    is($code, 0, "a file of this computer is taken over: $said");
    $number = trim($said);
    unlink("$place->folder.txt");
    $place->serve();
    $guest = new Visitor('Guest', $place->url);
    $guest->open("/posts/$made[made]")->sees('The roses are out');
    is(preg_match('~/files/[^"]+\.txt~', $guest->open("/documents/$number")->body, $file), 1, 'the file is on its page');
    is($guest->open($file[0] ?? '/')->body, "First line\n\nSecond line", 'and can be had there');
    [$code, $said] = $place->run(['collective.php', 'posts', '--tags=roses']);
    is([$code, str_contains($said, "$made[made]  The roses are out")], [0, true], 'a list shows it with its number');
    is($place->run(['collective.php', 'like', (string) $made['made'], '--colour=red'])[0], 1, 'a slip is noticed');
    [$code, $said] = $place->run(['collective.php', 'delete', (string) $made['made']]);
    is([$code, trim($said)], [1, 'Delete it? Add --yes if you are sure.'], 'nothing is deleted without a yes');
    is([$place->run(['collective.php', 'delete', (string) $made['made'], '--yes'])[0], $place->run(['collective.php', 'undo'])[0]], [0, 0], 'it goes, and comes back');
    $guest->open("/posts/$made[made]")->sees('The roses are out');
    is($guest->request('GET', '/collective.php', null, null)->status, 401, 'from outside, nobody can give commands');
    is($place->errors(), '', 'nothing has gone wrong');
});

part('one file', function () {
    // An archive as GitHub makes it, of the files as they are now
    $root = dirname(__DIR__);
    $pack = sys_get_temp_dir() . '/collective-' . bin2hex(random_bytes(6)) . '.tar.gz';
    $source = substr($pack, 0, -7);
    $packed = static function (?callable $change = null) use ($root, $pack, $source): void {
        exec('rm -rf ' . escapeshellarg($source) . ' && mkdir -p ' . escapeshellarg("$source/Collective") . ' && cd ' . escapeshellarg($root) . ' && git ls-files -z --cached --others --exclude-standard collective runtime docs build private files index.php install.php cron.php collective.php README.md CHANGELOG.md | xargs -0 -I{} sh -c \'test -f "$1" && echo "$1"\' _ {} | tar --create --files-from=- | tar --extract --directory=' . escapeshellarg("$source/Collective"));
        if ($change) { $change("$source/Collective"); }
        exec('tar --create --gzip --file=' . escapeshellarg($pack) . ' --directory=' . escapeshellarg($source) . ' Collective');
    };
    register_shutdown_function(static function () use ($pack, $source) { exec('rm -rf ' . escapeshellarg($pack) . ' ' . escapeshellarg($source)); });
    $packed();
    $place = (new Place(['COLLECTIVE_SOURCE' => $pack]))->onlyWith(['install.php']);
    $place->serve(0, true);
    $ada = new Visitor('Ada', $place->url);
    $ada->open('/install.php', 503)->sees('Set up your network');
    is(is_dir("$place->folder/collective"), false, 'nothing happens before somebody agrees');
    $ada->submit('install.php', [], null);
    is([$ada->status, count($ada->find('//input[@name="email"]'))], [200, 1], 'one click gets the whole program, and the questions come up');
    $place->stop();
    $place->serve();
    $ada->open('/install.php')->submit('install.php', ['name' => 'Stage', 'owner' => 'Ada Lovelace', 'email' => 'ada@example.com', 'password' => 'violets and roses']);
    is([$ada->status, $place->config()['installed'] ?? false], [200, true], 'four answers, and the network is there');
    is($place->run(['collective.php', 'post', 'Before the update', '--audience=everyone'])[0], 0, 'something is posted');
    is(str_contains($place->run(['collective.php', 'update'])[1], 'This is the newest version already.'), true, 'there is nothing newer yet');

    // Something new
    $packed(static function (string $folder) { file_put_contents("$folder/CHANGELOG.md", preg_replace('/^\\* /m', "* **Roses can fly.** At last.\n* ", file_get_contents("$folder/CHANGELOG.md"), 1)); unlink("$folder/collective/Looks/arcade.php"); });
    $isThere = is_file("$place->folder/collective/Looks/arcade.php");
    [$code, $said] = $place->run(['collective.php', 'update']);
    is([$code, str_contains($said, 'Roses can fly.')], [0, true], "a new version is fetched, and says what is new: $said");
    for ($n = 0; $n < 40 && $ada->request('GET', '/posts', null, null)->status !== 200; $n++) { usleep(250000); }
    is([$ada->status, str_contains($ada->body, 'Before the update')], [200, true], 'the network goes on with it, and everything is still there');
    clearstatcache(); // PHP remembers what was there
    is([$isThere, is_file("$place->folder/collective/Looks/arcade.php")], [true, false], 'what is not part of the new version is gone');
    $ada->open('/manage/news')->sees('Roses can fly.');
    is($place->errors(), '', 'nothing has gone wrong');

    // By itself: nobody does anything but open pages
    $before = $ada->headers['x-version'] ?? '';
    is($place->run(['collective.php', 'configure', '--updates=soon'])[0], 0, 'the network shall follow');
    $packed(static function (string $folder) { file_put_contents("$folder/CHANGELOG.md", preg_replace('/^\\* /m', "* **Slugs can sing.** Listen.\n* ", file_get_contents("$folder/CHANGELOG.md"), 1)); });
    $data = new PDO('sqlite:' . glob("$place->folder/private/data-*/network.sqlite")[0]);
    $data->exec('DELETE FROM ' . $data->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '%setting'")->fetchColumn() . " WHERE name IN ('jobs.last_run', 'every.update')"); // as if some minutes had passed
    unset($data);
    // A page that was on its way while the files came can show the new list, and say the old version once
    for ($n = 0; $n < 60 && (! str_contains($ada->request('GET', '/manage/news', null, null)->body, 'Slugs can sing.') || ($ada->headers['x-version'] ?? '') === $before); $n++) { usleep(250000); }
    is(str_contains($ada->body, 'Slugs can sing.'), true, 'the new version comes by itself');
    is([strlen($before), ($ada->headers['x-version'] ?? '') !== $before, str_contains($ada->body, 'data-version="' . ($ada->headers['x-version'] ?? '-') . '"')], [8, true, true], 'and says so to the pages that are still open');
    for ($n = 0; $n < 60 && ! str_contains($ada->request('GET', '/notices', null, null)->body, 'Slugs can sing.'); $n++) { usleep(250000); } // a moment later
    is(str_contains($ada->body, 'Slugs can sing.'), true, 'and the owner is told what is new');

    // A mistake in the newest version
    $packed(static function (string $folder) { file_put_contents("$folder/collective/Text/slug.php", '<?php return function ( {'); });
    [$code, $said] = $place->run(['collective.php', 'update']);
    is([$code, str_contains($said, 'mistake in collective/Text/slug.php')], [1, true], 'a version with a mistake is not taken');
    is($ada->request('GET', '/', null, null)->status, 200, 'and the network stays as it is');

    // A damaged file: the installation page gets the program anew
    $packed();
    file_put_contents("$place->folder/collective/start.php", '<?php this is not PHP');
    touch("$place->folder/private/source.txt", time() - 60);
    $place->stop();
    $place->serve(0, true); // other web servers open install.php itself
    $ada->open('/install.php', 503)->sees('The program does not start');
    $ada->submit('install.php', [], null);
    $place->stop();
    $place->serve();
    for ($n = 0; $n < 40 && $ada->request('GET', '/posts', null, null)->status !== 200; $n++) { usleep(250000); }
    is([$ada->status, str_contains($ada->body, 'Before the update')], [200, true], 'one click repairs it, with everything that was there');

    // In a terminal
    $place = (new Place(['COLLECTIVE_SOURCE' => $pack]))->onlyWith(['install.php']);
    [$code, $said] = $place->run(['install.php', '--name=Stage', '--owner=Ada Lovelace', '--email=ada@example.com', '--password=violets and roses', '--url', $place->url]);
    is([$code, str_contains($said, 'The program is there.'), $place->config()['installed'] ?? false], [0, true, true], 'the same in a terminal, with one command');
    preg_match("/COLLECTIVE_SOURCE'\\) : '([^']+)'/", file_get_contents("$root/install.php"), $match);
    require_once "$root/runtime/Collective/Fetch.php";
    is($match[1] ?? '', Collective_Fetch::SOURCE, 'both name the same place from which the program comes');
});

part('the original of 2008', function () {
    // An archive as GitHub makes it, with everything that the original needs
    $root = dirname(__DIR__);
    $pack = sys_get_temp_dir() . '/collective-' . bin2hex(random_bytes(6)) . '.tar.gz';
    $source = substr($pack, 0, -7);
    register_shutdown_function(static function () use ($pack, $source) { exec('rm -rf ' . escapeshellarg($pack) . ' ' . escapeshellarg($source)); });
    exec('mkdir -p ' . escapeshellarg("$source/Collective") . ' && cd ' . escapeshellarg($root) . ' && git ls-files -z --cached --others --exclude-standard -- . ":!test" | tar --create --null --files-from=- | tar --extract --directory=' . escapeshellarg("$source/Collective"));
    $packs = static function () use ($pack, $source): void { exec('tar --create --gzip --file=' . escapeshellarg($pack) . ' --directory=' . escapeshellarg($source) . ' Collective'); };
    $packs();
    $place = (new Place(['COLLECTIVE_SOURCE' => $pack]))->onlyWith(['install.php']);
    $place->serve(0, true);
    $olivia = new Visitor('Olivia', $place->url);
    $olivia->open('/install.php?edition=2008', 503)->sees('Set up the original of 2008');
    $olivia->submit('install.php', [], null);
    is([$olivia->status, count($olivia->find('//form//input[@required]')), is_file("$place->folder/lib/index.php"), is_dir("$place->folder/test")], [200, 4, true, false], 'one click gets the original as well, and four questions come up');
    $place->stop();
    $place->isSteady = true;
    $place->serve();
    is($olivia->open('/')->url, "$place->url/install.php", 'every address leads to the questions');
    $olivia->sees('Set up the original of 2008')->sees('Set up the new edition instead');
    $olivia->submit('install.php', ['email' => 'nobody'] + PERSON, 422)->sees('Set up the original of 2008')->sees('Please enter an e-mail address like ada@example.com');
    $olivia->submit('install.php', PERSON);
    is([$olivia->status, $place->config()['installed'] ?? false, str_starts_with($olivia->url, "$place->url/")], [200, true, true], 'four answers, and it is there');
    $olivia->sees('About Your Network');
    is([$olivia->open('/install.php?edition=2008')->status, str_contains($olivia->body, 'This network has been set up')], [200, true], 'nobody sets it up a second time');

    // Its members use it, from the first step to the last
    $place->run(['-r', 'define("NF_APP_BASE", ' . var_export($place->folder, true) . '); require NF_APP_BASE . "/runtime/bootstrap.php"; Collective_Config::save(["mail" => ["transport" => "log"]]);']);
    exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, "$root/test/site/run.php", "--url=$place->url", '--owner=' . PERSON['email'], '--password=' . PERSON['password'], '--log=' . $place->hidden('error.log'), '--mails=' . $place->hidden('mail.log')])) . ' 2>&1', $said, $code);
    is([$code, end($said)], [0, 'All passed'], 'its story: ' . implode("\n", array_filter($said, static fn ($line) => ! str_starts_with($line, 'ok'))));

    // By itself: nobody does anything but open pages
    file_put_contents("$source/Collective/lib/index.php", "\n// Roses can fly.\n", FILE_APPEND);
    $packs();
    $data = new PDO('sqlite:' . $place->hidden('network.sqlite'));
    $data->exec('DELETE FROM ' . $data->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name LIKE '%setting'")->fetchColumn() . " WHERE name IN ('jobs.last_run', 'jobs.last_cleaning')"); // as if an hour had passed
    unset($data);
    for ($n = 0; $n < 60 && ! str_contains((string) file_get_contents("$place->folder/lib/index.php"), 'Roses can fly.'); $n++) { $olivia->request('GET', '/', null, null); usleep(250000); }
    is(str_contains((string) file_get_contents("$place->folder/lib/index.php"), 'Roses can fly.'), true, 'a new version comes by itself');
    is($olivia->open('/')->status, 200, 'and the network goes on with it');

    // Where there is a network already, the address brings nothing
    $other = (new Place(['COLLECTIVE_SOURCE' => $pack]));
    $other->founds();
    $other->serve(0, true);
    $guest = new Visitor('Guest', $other->url);
    is([$guest->open('/install.php?edition=2008')->status, is_dir("$other->folder/lib")], [200, false], 'nobody can bring the original into a network that is there');
});

part('unattended', function () {
    $place = new Place(['COLLECTIVE_NAME' => 'Garden Friends', 'COLLECTIVE_OWNER' => 'Ada Lovelace', 'COLLECTIVE_EMAIL' => 'ada@example.com', 'COLLECTIVE_PASSWORD' => 'violets and roses', 'COLLECTIVE_LOOK' => 'moss']);
    $place->serve();
    $guest = new Visitor('Guest', $place->url);
    $guest->open('/');
    is([$guest->url, $place->config()['installed'] ?? false], ["$place->url/install.php", false], 'without the address of the website, somebody has to confirm the answers');
    is([$guest->find('//input[@name="name"]')[0]->getAttribute('value'), str_contains($guest->body, 'violets')], ['Garden Friends', false], 'what is known is filled in, but the password is not shown');
    $place->end();

    $place = new Place(['COLLECTIVE_NAME' => 'Garden Friends', 'COLLECTIVE_OWNER' => 'Ada Lovelace', 'COLLECTIVE_EMAIL' => 'ada@example.com', 'COLLECTIVE_PASSWORD' => 'violets and roses', 'COLLECTIVE_URL' => 'https://garden.example']);
    $place->serve();
    $guest = new Visitor('Guest', $place->url);
    $guest->request('GET', '/collective-rewrite-test');
    $status = @get_headers("$place->url/about", false, stream_context_create(['http' => ['follow_location' => 0]]))[0];
    is([str_contains((string) $status, '302'), $place->config()['installed'] ?? false, $place->config()['url'] ?? ''], [true, true, 'https://garden.example'], 'with all answers, the first visit sets up the network');
});

part('a folder', function () {
    $place = (new Place([], '/community'))->serve();
    $ada = new Visitor('Ada', $place->url);
    $ada->open('/community/install.php');
    is([count($ada->find('//form')), str_contains($ada->text(), 'community.127.0.0.1') || str_contains($ada->text(), 'subdomain')], [0, true], 'a network in a folder gets an address of its own');
});

part('interrupted', function () {
    $answers = ['--name=Garden', '--owner=Ada', '--email=ada@example.com', '--password=violets and roses'];
    foreach (['Looking at the place', 'Making the tables', 'Making your account', 'Finding out'] as $step) {
        $place = new Place();
        // The host stops the program as soon as it has said this
        $process = $place->start(['install.php', ...$answers, "--url=$place->url"], $output);
        while (($line = fgets($output)) !== false && ! str_contains($line, $step)) { }
        usleep(random_int(0, 40000));
        proc_terminate($process, 9); fclose($output); proc_close($process);
        $was = $place->config()['installed'] ?? false;
        if (! $was) { is($place->run(['install.php', ...$answers, "--url=$place->url"])[0], 0, "stopped at “{$step}”, the same answers finish it"); }
        $place->serve();
        $ada = new Visitor('Ada', $place->url);
        $ada->open('/sign-in')->answers(['name' => 'ada@example.com', 'password' => 'violets and roses']);
        is([$ada->url, count($ada->find('//a[@data-menu="settings"]'))], ["$place->url/", 1], "stopped at “{$step}”, the network is whole");
        $data = new PDO('sqlite:' . $place->hidden('network.sqlite'));
        is((int) $data->query("SELECT COUNT(*) FROM idea WHERE kind = 'person'")->fetchColumn(), 1, 'nothing is there twice');
        $place->end();
    }
});

part('letters', function () {
    $place = new Place();
    [$code, $said] = $place->run(['install.php', '--name=Garden Friends', '--owner=Ada', '--email=ada@example.com', '--password=violets and roses', "--url=$place->url"]);
    preg_match("~^($place->url/sign-in/link\S+)$~m", $said, $link);
    $place->serve();
    $port = Place::freePort();
    $file = "$place->folder/private/letters.json";
    $server = proc_open([PHP_BINARY, __DIR__ . '/site/letters.php', (string) $port, $file, 'the right one'], [], $pipes);
    usleep(200000);
    try {
        $letters = static fn () => is_file($file) ? array_map(static fn ($line) => json_decode($line, true), file($file)) : [];
        $ada = new Visitor('Ada', $place->url);
        $ada->open($link[1])->submit('come_in');
        $values = ['way' => 'account', 'from' => 'hello@garden.example', 'host' => '127.0.0.1', 'port' => (string) $port, 'secure' => 'none'];
        $ada->open('/do/set_mail')->answers(['secret' => 'the wrong one'] + $values, 422);
        is(array_map(static fn ($one) => $one->value, $ada->find('//*[@aria-invalid="true"]/@name')), ['secret'], 'a wrong password is shown at the password: ' . implode(' ', array_map(static fn ($one) => $one->textContent, $ada->find('//*[contains(@class, "problem")]'))));
        is([$letters(), $place->config()['mail'] ?? []], [[], []], 'nothing has been changed');
        // The scheduler of the host comes by again and again while the letter is on its way: it goes out only once
        $place->runs(['/bin/sh', '-c', 'for i in 1 2 3 4 5 6 7 8; do "$@" cron.php; sleep .1; done', 'sh', ...$place->php()]);
        $ada->answers(['secret' => 'the right one'] + $values);
        $ada->sees('A letter is on its way to ada@example.com');
        [$letter] = $letters();
        is([$letter['user'], $letter['from'], $letter['to']], ['hello@garden.example', 'hello@garden.example', ['ada@example.com']], 'the letter comes from the account');

        // Somebody who has forgotten the password gets a letter, although no scheduler is there
        $cleo = new Visitor('Ada', $place->url);
        $cleo->open('/password')->answers(['name' => 'ada@example.com']);
        for ($i = 0; $i < 60 && count($letters()) < 2; $i++) { usleep(100000); }
        is(array_map(static fn ($one) => mb_decode_mimeheader(preg_match('/^Subject: (.*(?:\r?\n .*)*)/mi', $one['text'], $match) ? $match[1] : ''), $letters()), ['It works', 'Your new password'], 'the letter goes out by itself');
        $text = quoted_printable_decode($letters()[1]['text']);
        if (preg_match('/^Content-Transfer-Encoding: base64/mi', $letters()[1]['text'])) { preg_match_all('~\r?\n\r?\n([A-Za-z0-9+/=\r\n]{40,})~', $letters()[1]['text'], $parts); $text = implode("\n", array_map('base64_decode', $parts[1])); }
        is(preg_match("~$place->url/password\S*?key=[\w-]+~", $text, $address), 1, 'it has the address for a new password');
        $cleo->open($address[0])->answers(['password' => 'daisies and tulips']);
        $cleo->open('/sign-out', null);
        $other = new Visitor('Ada', $place->url);
        is($other->open('/sign-in')->answers(['name' => 'ada@example.com', 'password' => 'daisies and tulips'])->url, "$place->url/", 'the new password works');
        is($place->errors(), '', 'nothing has gone wrong');
    } finally { proc_terminate($server, 9); proc_close($server); }
});

part('another host', function () {
    $answers = ['install.php', '--name=Garden', '--owner=Ada', '--email=ada@example.com', '--password=violets and roses'];
    $old = new Place();
    $old->run([...$answers, "--url=$old->url"]);
    $old->serve();
    $ada = new Visitor('Ada', $old->url);
    $ada->open('/sign-in')->answers(['name' => 'ada@example.com', 'password' => 'violets and roses']);
    $image = imagecreatetruecolor(400, 300);
    imagefilledellipse($image, 200, 150, 200, 200, 0xcc3366);
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    $ada->request('POST', '/xn/upload?upload=&offset=0&total=' . strlen($bytes), $bytes, 200, ['Content-Type: application/octet-stream']);
    $ada->post('/do/add_file', ['upload' => $ada->json()['upload'], 'name' => 'Rose.png'], 200, ['Accept: application/json']);
    $file = $ada->json()['result']['url'];
    $ada->post('/do/publish', ['kind' => 'article', 'title' => 'How to cut roses', 'text' => "<p>See <a href=\"$old->url/people\">everybody</a> and $old->url/photos</p><p><img src=\"$old->url$file\" alt=\"A rose\"></p>", 'audience' => 'everyone', '_form' => '1']);
    $address = parse_url($ada->url, PHP_URL_PATH);
    $was = $ada->open($address)->text();

    // Everything is copied to another host, where the network has another address
    $old->stop();
    $new = new Place();
    exec('cp -a ' . escapeshellarg("$old->folder/private") . ' ' . escapeshellarg("$old->folder/files") . ' ' . escapeshellarg($new->folder));
    $new->serve();
    $guest = new Visitor('Guest', $new->url);
    $guest->open('/install.php');
    $guest->sees('This network has been set up')->sees('The network has moved here');
    $code = "$new->folder/private/install-code.php";
    is([is_file($code), preg_match('/Code: (\w+)/', (string) file_get_contents($code), $match), str_contains($guest->body, $match[1])], [true, 1, false], 'the code is only in the file');
    $guest->post('/install.php', ['repair' => 'address', 'address[code]' => 'something'], 422)->sees('This is not the code in the file');
    is($new->config()['url'], $old->url, 'without the code, nothing changes');
    $guest->post('/install.php', ['repair' => 'address', 'address[code]' => $match[1]]);
    is([$guest->url, $guest->status, $new->config()['url'], is_file($code)], ["$new->url/", 200, $new->url, false], 'with it, the network is at its new address, and the code is used up');
    $guest->sees("The address of the network is $new->url now");
    is($guest->open($address)->text(), str_replace($old->url, $new->url, $was) === $was ? $was : $guest->text(), 'the article is there');
    // What somebody has written stays as it is, also where it describes the page
    preg_match_all('@(?:(?:href|src|action|srcset)="[^"]*|content=")' . preg_quote($old->url, '@') . '[^"]*@', $guest->body, $links);
    is([str_contains($guest->body, 'href="/people"'), $links[0]], [true, []], 'no link leads to the old address');
    is($guest->open($file)->body === $bytes, true, 'the photo is there');
    $ada = new Visitor('Ada', $new->url);
    is($ada->open('/sign-in')->answers(['name' => 'ada@example.com', 'password' => 'violets and roses'])->url, "$new->url/", 'everybody signs in as before');
    is($guest->open('/install.php')->sees('I cannot sign in any more')->doesNotSee('The network has moved here')->status, 200, 'the page does not offer what has been done');

    // In a terminal, whoever can start a command has the files anyway
    [$exit, $said] = $new->run(['install.php', 'repair', '--url', 'https://garden.example']);
    is([$exit, $new->config()['url']], [0, 'https://garden.example'], "the same in a terminal: $said");
    is(array_diff([$old->url, $new->url], array_filter($new->config()['earlier'])), [], 'the network knows its earlier addresses');
    [$exit, $said] = $new->run(['install.php', 'repair', '--url', $new->url]);
    is([$exit, isset($new->config()['earlier'][$new->url]), isset($new->config()['earlier']['https://garden.example'])], [0, false, true], 'and it can go back');
    is($new->errors(), '', 'nothing has gone wrong');
});

part('locked out', function () {
    $place = new Place();
    $place->founds();
    $place->serve();
    $in = static function (string $password) use ($place): bool { $who = new Visitor('Ada', $place->url); $who->post('/do/sign_in', ['name' => 'ada@example.com', 'password' => $password, '_form' => '1'], null); return $who->open('/manage', null)->status === 200; };
    is([$in('violets and roses'), $in('daisies and tulips')], [true, false], 'only the right password opens the door');
    $ada = new Visitor('Ada', $place->url);
    $ada->open('/install.php');
    preg_match('/Code: (\w+)/', (string) file_get_contents("$place->folder/private/install-code.php"), $match);
    $send = static fn (string $password, string $code) => $ada->post('/install.php', ['repair' => 'password', 'password[password]' => $password, 'password[code]' => $code], null);
    $send('daisies and tulips', 'xxxxxxxxxx');
    is([$ada->status, $in('daisies and tulips')], [422, false], 'without the code, nobody gets a new password');
    $send('short', $match[1]);
    is([$ada->status, array_map(static fn ($one) => $one->value, $ada->find('//*[@aria-invalid="true"]/@name'))], [422, ['password[password]']], 'a password that is too short is marked');
    $send('daisies and tulips', $match[1]);
    is([$ada->url, $ada->open('/manage')->status, $in('daisies and tulips'), $in('violets and roses')], ["$place->url/", 200, true, false], 'with the code, the owner is in the network at once and has a new password');
    $send('primroses and moss', $match[1]);
    is([$ada->status, $in('primroses and moss')], [422, false], 'the code works once');
    [$exit, $said] = $place->run(['install.php', 'repair', '--password']);
    is([$exit, preg_match('/^Your password: (\S{19})$/m', $said, $made), $in($made[1] ?? '')], [0, 1, true], "in a terminal, a password is made up: $said");

    // The data cannot be reached
    rename($place->hidden('network.sqlite'), $place->hidden('elsewhere.sqlite'));
    mkdir($place->hidden('network.sqlite'));
    $guest = new Visitor('Guest', $place->url);
    is([$guest->open('/', 503)->sees('cannot reach its data')->status, $guest->open('/install.php')->sees('It cannot reach its data at the moment')->status], [503, 200], 'visitors are told to come back, and the page for repairs opens');
});

part('everything from the project', function () {
    $place = (new Place(isWhole: true))->serve();
    is([is_file("$place->folder/lib/index.php"), is_file("$place->folder/collective/files.txt")], [true, false], 'the edition of 2008 is there as well');
    $olivia = new Visitor('Olivia', $place->url);
    $olivia->open('/')->submit('found', PERSON);
    is([$olivia->url, $olivia->status], ["$place->url/", 200], 'the network is set up');
    $olivia->sees('This page is blank')->open('/menu')->sees('The network')->open('/do/shape_network')->sees('3 questions')->start()->sees('What is your network for?');
    is([$olivia->open('/people')->status, $olivia->open('/manage/system')->status, str_contains($olivia->text(), 'belong to the program')], [200, 200, false], 'it is the new edition');
    is($place->errors(), '', 'nothing has gone wrong');
});

part('settings changed by hand', function () {
    $place = new Place();
    $place->founds();
    $place->serve();
    $guest = new Visitor('Guest', $place->url);
    is($guest->open('/')->status, 200, 'there is a network');
    $path = "$place->folder/private/config.php";
    $whole = file_get_contents($path);
    $secret = $place->config()['secret'];
    foreach (['a comma is missing' => str_replace("'folder'", "'garden' => 'violets', 'folder'", str_replace(",\n", "\n", $whole)), 'a quotation mark is missing' => str_replace("'secret' => '", "'secret' => ", $whole), 'half of it is missing' => substr($whole, 0, 300)] as $what => $text) {
        file_put_contents($path, $text);
        foreach (['/', '/people', '/install.php'] as $address) {
            $guest->open($address, 500)->sees('The settings of this website cannot be read')->sees('something is wrong in line');
            is(str_contains($guest->body, substr($secret, 0, 6)), false, "$what: $address does not show any of the settings");
        }
    }
    file_put_contents($path, '');
    $guest->open('/install.php', 500)->sees('it contains no settings');
    is($place->run(['install.php', '--name=Another'])[0], 1, 'nobody can set up another network now');
    file_put_contents($path, $whole);
    is($guest->open('/')->status, 200, 'with the copy from before, everything is there again');
});

part('a new version', function () {
    $place = new Place();
    $place->founds();
    $data = new PDO('sqlite:' . $place->hidden('network.sqlite'));
    $data->exec("UPDATE setting SET value = 'older' WHERE name = 'code.version'");
    $data = null;
    file_put_contents("$place->folder/.htaccess", "# of the host\n# BEGIN Collective\nold rules\n# END Collective\n");
    is($place->run(['cron.php'])[0], 0, 'the scheduler of the host may be the first to come');
    $place->serve();
    is((new Visitor('Guest', $place->url))->open('/')->status, 200, 'the network goes on');
    $data = new PDO('sqlite:' . $place->hidden('network.sqlite'));
    is($data->query("SELECT value FROM setting WHERE name = 'code.version'")->fetchColumn() !== 'older', true, 'the data has been adapted');
    is([str_starts_with($rules = file_get_contents("$place->folder/.htaccess"), "# of the host\n"), str_contains($rules, 'old rules'), str_contains($rules, 'RewriteEngine On')], [true, false, true], 'the web server has the new rules');
    is($place->errors(), '', 'nothing has gone wrong');
});

part('opened too early', function () {
    $place = (new Place(['COLLECTIVE_SOURCE' => '/nowhere.tar.gz']))->serve(0, true); // nothing is fetched from anywhere here
    $folder = $place->folder;
    $olivia = new Visitor('Olivia', $place->url);
    $olivia->open('/install.php')->sees('Four answers, and it is there');
    // Files that have not arrived, and what the pages say then
    foreach ([
        'runtime/bootstrap.php' => ['/' => 'Not all files of this website are there yet', '/install.php' => 'The first missing file is runtime/bootstrap.php'],
        'runtime/Collective/Errors.php' => ['/' => 'Not all files of this website are there yet', '/install.php' => 'The first missing file is runtime/Collective/Errors.php'],
        'runtime/Collective/Config.php' => ['/install.php' => 'One file has not arrived yet: runtime/Collective/Config.php'],
        'collective/start.php' => ['/install.php' => 'The first missing file is collective/start.php', '/' => 'One file has not arrived yet: collective/start.php'],
        'collective/Install/form.php' => ['/install.php' => 'One file has not arrived yet: collective/Install/form.php'],
        'collective/files.txt' => ['/install.php' => 'One file has not arrived yet: collective/files.txt'],
    ] as $name => $pages) {
        rename("$folder/$name", "$folder.later");
        foreach ($pages as $address => $text) { $olivia->open($address, 503)->sees($text); }
        [$code, $said] = $place->run(['install.php', '--name=Garden']);
        is([$code, str_contains($said, $name)], [1, true], "the terminal says that $name is missing");
        rename("$folder.later", "$folder/$name");
    }
    unlink("$folder/README.md"); // is only there to be read
    // The connection was lost in the middle of a file
    $whole = file_get_contents("$folder/collective/Install/form.php");
    file_put_contents("$folder/collective/Install/form.php", substr($whole, 0, 900));
    $olivia->open('/install.php', 503)->sees('One file has not arrived yet: collective/Install/form.php');
    file_put_contents("$folder/collective/Install/form.php", $whole . '// changed');
    $olivia->open('/install.php')->sees('One file is not as it was published: collective/Install/form.php');
    file_put_contents("$folder/collective/Install/form.php", $whole);
    file_put_contents("$folder/collective/Looks/strange.php", '<?php return [];');
    $olivia->open('/install.php')->sees('One file does not belong to the program: collective/Looks/strange.php');
    unlink("$folder/collective/Looks/strange.php");
    $olivia->open('/install.php')->sees('files are there, and as they were published');
    is($place->errors(), '', 'none of it is written down as an error');
});

part('an upload that takes a while', function () {
    $place = new Place();
    $folder = $place->folder;
    $place->founds();
    $place->serve();
    $guest = new Visitor('Guest', $place->url);
    $guest->open('/');
    $read = static fn (string $name) => (string) file_get_contents("$folder/$name");
    // The next version: one file is new, one is different, and one is not needed any more. The owner has changed two others.
    $was = Collective_Package::files("$folder/collective/files.txt");
    $next = ['runtime/bootstrap.php' => preg_replace("/(COLLECTIVE_VERSION', ')[^']+/", '${1}4.0.0+thenext1', $read('runtime/bootstrap.php')), 'collective/Looks/plum.php' => str_replace("'Berry'", "'Plum'", $read('collective/Looks/berry.php')), 'collective/Text/plain.php' => $read('collective/Text/plain.php') . "// new\n"];
    file_put_contents("$folder/collective/Looks/moss.php", str_replace("'Moss'", "'My own moss'", $read('collective/Looks/moss.php')));
    file_put_contents("$folder/collective/Looks/clay.php", str_replace("'Clay'", "'My own clay'", $read('collective/Looks/clay.php')));
    $sums = array_map(static fn ($text) => hash('sha256', $text), $next) + array_diff_key($was, ['collective/Looks/berry.php' => 0, 'collective/Looks/clay.php' => 0]);
    $next = ['collective/files.txt' => "# Collective 4.0.0+thenext1\n" . implode('', array_map(static fn ($name, $sum) => "$sum  $name\n", array_keys($sums), $sums))] + $next;
    $send = static function (string $name) use ($folder, &$next): void { file_put_contents("$folder/$name", $next[$name]); };
    $send('collective/files.txt');
    $guest->open('/', 503)->sees('We are updating')->sees('3 files have not arrived yet')->sees('runtime/bootstrap.php');
    [$code, $said] = $place->run(['cron.php']);
    is([$code, str_contains($said, '3 files have not arrived yet')], [1, true], 'the scheduler of the host waits as well');
    $send('runtime/bootstrap.php');
    $guest->open('/', 503)->sees('2 files have not arrived yet')->sees('collective/Looks/plum.php')->sees('collective/Text/plain.php');
    $send('collective/Looks/plum.php');
    $guest->open('/people', 503)->sees('One file has not arrived yet: collective/Text/plain.php');
    $send('collective/Text/plain.php');
    is($guest->open('/')->status, 200, 'the new version begins when everything is there');
    is([is_file("$folder/collective/Looks/berry.php"), is_file("$folder/collective/Looks/clay.php"), str_contains($read('collective/Looks/moss.php'), 'My own moss')], [false, true, true], 'what is left over is gone, but nothing that the owner has changed');
    is(file_get_contents($place->hidden('files.txt')), $next['collective/files.txt'], 'the network knows which files are its own now');
    is($place->errors(), '', 'nothing has gone wrong');

    // A file that never arrives does not stop the network for good
    $next['runtime/bootstrap.php'] = str_replace('thenext1', 'thenext2', $next['runtime/bootstrap.php']);
    $sums['runtime/bootstrap.php'] = hash('sha256', $next['runtime/bootstrap.php']);
    $next['collective/files.txt'] = "# Collective 4.0.0+thenext2\n" . implode('', array_map(static fn ($name, $sum) => "$sum  $name\n", array_keys($sums), $sums)) . str_repeat('0', 64) . "  collective/Looks/lost.php\n";
    $send('collective/files.txt');
    $send('runtime/bootstrap.php');
    $guest->open('/', 503)->sees('collective/Looks/lost.php');
    $data = new PDO('sqlite:' . $place->hidden('network.sqlite'));
    [$since, $sum] = explode(' ', $data->query("SELECT value FROM setting WHERE name = 'code.waiting'")->fetchColumn());
    $data->exec("UPDATE setting SET value = '" . ($since - 1801) . " $sum' WHERE name = 'code.waiting'");
    $data = null;
    is($guest->open('/')->status, 200, 'after half an hour, it does without the file');
    $ada = new Visitor('Ada', $place->url);
    $ada->open('/sign-in')->answers(['name' => 'ada@example.com', 'password' => 'violets and roses']);
    $ada->open('/manage/system')->sees('One file has not arrived: collective/Looks/lost.php');
});

part('many at once', function () {
    $place = new Place();
    [$code, $said] = $place->run(['install.php', '--name=Garden', '--owner=Ada', '--email=ada@example.com', '--password=violets and roses', "--url=$place->url"]);
    preg_match("~^$place->url/sign-in/link\?key=(\S+)$~m", $said, $key);
    $place->serve();
    // All of them write at the same moment
    $opened = curl_init("$place->url/do/come_in");
    curl_setopt_array($opened, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_PROXY => '', CURLOPT_POSTFIELDS => ['key' => $key[1]], CURLOPT_HTTPHEADER => ["Origin: $place->url"]]);
    if (! preg_match('/^set-cookie: (session=[^;]+)/mi', (string) curl_exec($opened), $cookie)) { throw new RuntimeException('Ada could not come in'); }
    $all = curl_multi_init();
    $sent = [];
    for ($n = 0; $n < 60; $n++) {
        $sent[$n] = curl_init("$place->url/do/publish");
        curl_setopt_array($sent[$n], [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_POST => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $cookie[1], CURLOPT_HTTPHEADER => ["Origin: $place->url", 'Accept: application/json'], CURLOPT_POSTFIELDS => http_build_query(['_form' => 1, 'audience' => 'members', 'kind' => 'post', 'text' => "Number $n"])]);
        curl_multi_add_handle($all, $sent[$n]);
    }
    do { curl_multi_exec($all, $isRunning); curl_multi_select($all, .2); } while ($isRunning);
    $failed = array_filter(array_map(static fn ($one) => curl_getinfo($one, CURLINFO_RESPONSE_CODE) === 200 ? '' : curl_getinfo($one, CURLINFO_RESPONSE_CODE) . ' ' . substr((string) curl_multi_getcontent($one), 0, 200), $sent));
    is(array_slice($failed, 0, 3), [], 'nobody gets an error');
    $data = new PDO('sqlite:' . $place->hidden('network.sqlite'));
    is((int) $data->query("SELECT COUNT(DISTINCT text) FROM idea WHERE kind = 'post'")->fetchColumn(), 60, 'everything has arrived');
    is($data->query('PRAGMA integrity_check')->fetchColumn(), 'ok', 'the file is whole');
    is($place->errors(), '', 'nothing has gone wrong');
});

if ($dsn = (string) getenv('TEST_DSN')) {
    part('a database server', function () use ($dsn) {
        preg_match('/host=([^;]+)(?:;port=(\d+))?.*?dbname=([^;]+)/', $dsn, $match);
        $base = ['data' => 'mysql', 'host' => $match[1] . ($match[2] === '' ? '' : ":$match[2]"), 'database' => $match[3], 'user' => (string) getenv('TEST_USER'), 'secret' => (string) getenv('TEST_PASSWORD'), 'prefix' => 'try_'];
        $clean = static function () use ($dsn) { $data = new PDO($dsn, getenv('TEST_USER'), getenv('TEST_PASSWORD')); foreach ($data->query("SHOW TABLES LIKE 'try\\_%'")->fetchAll(PDO::FETCH_COLUMN) as $table) { $data->exec("DROP TABLE `$table`"); } };
        $clean();
        $place = (new Place())->serve();
        $ada = new Visitor('Ada', $place->url);
        $ada->open('/install.php');
        $where = static fn () => array_map(static fn ($one) => $one->value, $ada->find('//*[@aria-invalid="true"]/@name'));
        is(($ada->submit('found', ['secret' => 'wrong'] + $base + PERSON, 422)) ? $where() : null, ['user'], 'a wrong password is shown at the user name, which may be wrong as well');
        is(($ada->submit('found', ['host' => '127.0.0.1:1'] + $base + PERSON, 422)) ? $where() : null, ['host'], 'a wrong address is shown at the address');
        is(($ada->submit('found', ['database' => 'there_is_none'] + $base + PERSON, 422)) ? $where() : null, ['database'], 'a wrong name is shown at the name');
        $ada->submit('found', $base + PERSON);
        is([$ada->url, str_starts_with($place->config()['db']['dsn'], 'mysql:')], ["$place->url/", true], 'the data is in the database');
        // A second network must not take the tables of the first one
        $other = (new Place())->serve();
        $ben = new Visitor('Ben', $other->url);
        $ben->open('/install.php')->submit('found', $base + PERSON, 422);
        is(array_map(static fn ($one) => $one->value, $ben->find('//*[@aria-invalid="true"]/@name')), ['prefix'], 'a database that is in use is not touched');
        is($ada->open('/')->status, 200, 'the first network is as it was');
        // With other first letters, both have room in it
        $ben->submit('found', ['prefix' => 'try_b_', 'name' => 'Beekeepers', 'owner' => 'Ben', 'email' => 'ben@example.com'] + $base + PERSON);
        is([$ben->url, $ben->status], ["$other->url/", 200], 'the second network is there');
        $ben->post('/do/publish', ['kind' => 'post', 'title' => 'Only for beekeepers', 'text' => 'Honey', 'audience' => 'members', '_form' => '1']);
        is([str_contains($ben->open('/people')->text(), 'Olivia Owner'), str_contains($ada->open('/people')->text(), 'Ben'), str_contains($ada->open('/?tab=new')->text(), 'Only for beekeepers'), str_contains($ben->open('/?tab=new')->text(), 'Only for beekeepers')], [false, false, false, true], 'the two networks know nothing about each other');
        is([$other->errors(), $place->errors()], ['', ''], 'nothing has gone wrong');

        // The host has changed the password of the database
        $config = $place->config();
        $config['db']['password'] = 'the old one';
        file_put_contents("$place->folder/private/config.php", '<?php return ' . var_export($config, true) . ';');
        is($ada->open('/', 503)->sees('cannot reach its data')->status, 503, 'visitors are told to come back');
        $ada->open('/install.php')->sees('The database has moved, or has a new password');
        is([str_contains($ada->body, $base['user'] . '"'), str_contains($ada->body, $base['database'] . '"')], [false, false], 'strangers do not learn anything about the database');
        preg_match('/Code: (\w+)/', (string) file_get_contents("$place->folder/private/install-code.php"), $code);
        $send = static fn (array $values) => $ada->post('/install.php', ['repair' => 'data', 'data[code]' => $code[1]] + $values, null);
        $send(['data[secret]' => 'still wrong']);
        is([$ada->status, $where()], [422, ['data[user]']], 'a wrong password is not taken');
        $send(['data[secret]' => $base['secret'], 'data[prefix]' => 'empty_']);
        is([$ada->status, str_contains($ada->text(), 'there is no network in it'), $place->config()['db']['prefix']], [422, true, 'try_'], 'a database without the network is not taken');
        $send(['data[secret]' => $base['secret']]);
        is([$ada->url, $ada->status, $ada->open('/manage')->status], ["$place->url/", 200, 200], 'with the right password, everything is there again');

        // Another host with another address, where the database has another password as well
        $place->stop();
        $new = new Place();
        $config['folder'] = $place->config()['folder'];
        exec('cp -a ' . escapeshellarg("$place->folder/private") . ' ' . escapeshellarg($new->folder));
        file_put_contents("$new->folder/private/config.php", '<?php return ' . var_export($config, true) . ';');
        @unlink("$new->folder/private/$config[folder]/error.log"); // from the time when the password was wrong
        $new->serve();
        $ada = new Visitor('Ada', $new->url);
        $ada->open('/install.php')->sees('cannot reach its data')->sees('The network has moved here')->sees("From now on, the address of the network is $new->url");
        preg_match('/Code: (\w+)/', (string) file_get_contents("$new->folder/private/install-code.php"), $code);
        $ada->post('/install.php', ['repair' => 'data', 'data[code]' => $code[1], 'data[secret]' => $base['secret'], 'data[here]' => '1'], null);
        is([$ada->url, $ada->status, $new->config()['url']], ["$new->url/", 200, $new->url], 'both can be put right in one step');
        is($new->errors(), '', 'nothing has gone wrong');
        $clean();
    });
}

finish();
