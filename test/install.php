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

const PERSON = ['name' => 'Garden <Friends> & "Co"', 'owner' => 'Olivia Owner', 'email' => 'owner@example.com', 'password' => 'violets and roses'];

$options = getopt('', ['part:']);
$checks = $failures = 0;
$running = [];

/** Compares what is with what has to be. */
function is(mixed $is, mixed $wanted, string $what): void {
    global $checks, $failures;
    $checks++;
    if ($is !== $wanted) { $failures++; echo "FAILED $what\n  is:     ", mb_strimwidth(var_export($is, true), 0, 1500, '…'), "\n  wanted: ", var_export($wanted, true), "\n"; }
}

/** One way of setting up a network. Without --part, it runs in a process of its own. */
function part(string $name, callable $do): void {
    global $options, $running, $failures;
    if (! isset($options['part'])) { $running[] = [proc_open([PHP_BINARY, __FILE__, "--part=$name"], [1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes), $pipes[1], $name]; return; }
    if ($options['part'] !== $name) { return; }
    [$before, $begun] = [$failures, microtime(true)];
    try { $do(); } catch (Throwable $e) { $failures++; echo "FAILED $name: {$e->getMessage()} (line {$e->getLine()})\n"; }
    if ($failures === $before) { printf("ok  %-22s %.1f s\n", $name, microtime(true) - $begun); }
}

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
    is(count($olivia->find('//section[contains(@class, "guide")]')), 1, 'the first steps are there');
    is((fileperms("$place->folder/private/config.php") & 0077), 0, 'other users of the server cannot read the settings');
    is(preg_match('/^data-[0-9a-f]{16}$/', $place->config()['folder']), 1, 'nobody can guess the folder with the data');
    foreach (['/manage/system', '/manage/content', '/discover', '/do/publish?kind=article', '/settings/account'] as $address) { is($olivia->open($address)->status, 200, "$address opens"); }

    $guest = new Visitor('Guest', $place->url);
    $guest->open('/install.php');
    is([count($guest->find('//form')), str_contains($guest->text(), 'owner@example.com')], [0, false], 'later, the page only says that there is a network');
    $guest->post('/install.php', ['email' => 'thief@example.com'] + PERSON, null);
    is((new Visitor('Thief', $place->url))->post('/do/sign_in', ['name' => 'thief@example.com', 'password' => PERSON['password'], '_form' => '1'], null)->status >= 400, true, 'nobody can set it up again');
    foreach (['/private/config.php', '/private/index.html', '/private/' . $place->config()['folder'] . '/network.sqlite', '/runtime/bootstrap.php', '/collective/start.php', '/docs/ROADMAP.md', '/CHANGELOG.md'] as $address) { is($guest->open($address, null)->status, 404, "$address is not for others"); }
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
    is(count($ada->find('//section[contains(@class, "guide")]')), 1, 'the owner is there');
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
    is(count($ada->find('//section[contains(@class, "guide")]')), 1, 'the owner is there');
    $other = new Visitor('Ada', $place->url);
    $other->open('/sign-in')->submit('/do/sign_in', ['name' => 'ada@example.com', 'password' => $password[1]]);
    is($other->url, "$place->url/", 'the password works');
    [$code, $said] = $place->run(['install.php', '--name', 'Another']);
    is([$code, str_contains($said, $place->url)], [1, true], 'a network that is there stays as it is');
    is($place->run(['cron.php'])[0], 0, 'the work in the background can be started');
    is($place->errors(), '', 'nothing has gone wrong');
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
        $ada->open('/sign-in')->submit('/do/sign_in', ['name' => 'ada@example.com', 'password' => 'violets and roses']);
        is([$ada->url, count($ada->find('//section[contains(@class, "guide")]'))], ["$place->url/", 1], "stopped at “{$step}”, the network is whole");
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
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $file = "$place->folder/private/letters.json";
    $server = proc_open([PHP_BINARY, __DIR__ . '/site/letters.php', (string) $port, $file, 'the right one'], [], $pipes);
    usleep(200000);
    try {
        $letters = static fn () => is_file($file) ? array_map(static fn ($line) => json_decode($line, true), file($file)) : [];
        $ada = new Visitor('Ada', $place->url);
        $ada->open($link[1])->submit('come_in');
        $values = ['way' => 'account', 'from' => 'hello@garden.example', 'host' => '127.0.0.1', 'port' => (string) $port, 'secure' => 'none'];
        $ada->open('/do/set_mail')->submit('set_mail', ['secret' => 'the wrong one'] + $values, 422);
        is(array_map(static fn ($one) => $one->value, $ada->find('//*[@aria-invalid="true"]/@name')), ['secret'], 'a wrong password is shown at the password: ' . implode(' ', array_map(static fn ($one) => $one->textContent, $ada->find('//*[contains(@class, "problem")]'))));
        is([$letters(), $place->config()['mail'] ?? []], [[], []], 'nothing has been changed');
        $ada->submit('set_mail', ['secret' => 'the right one'] + $values);
        $ada->sees('A letter is on its way to ada@example.com');
        [$letter] = $letters();
        is([$letter['user'], $letter['from'], $letter['to']], ['hello@garden.example', 'hello@garden.example', ['ada@example.com']], 'the letter comes from the account');

        // Somebody who has forgotten the password gets a letter, although no scheduler is there
        $cleo = new Visitor('Ada', $place->url);
        $cleo->open('/password')->submit('forget_password', ['name' => 'ada@example.com']);
        for ($i = 0; $i < 60 && count($letters()) < 2; $i++) { usleep(100000); }
        is(count($letters()), 2, 'the letter goes out by itself');
        $text = quoted_printable_decode($letters()[1]['text']);
        if (preg_match('/^Content-Transfer-Encoding: base64/mi', $letters()[1]['text'])) { preg_match_all('~\r?\n\r?\n([A-Za-z0-9+/=\r\n]{40,})~', $letters()[1]['text'], $parts); $text = implode("\n", array_map('base64_decode', $parts[1])); }
        is(preg_match("~$place->url/password\S*?key=[\w-]+~", $text, $address), 1, 'it has the address for a new password');
        $cleo->open($address[0])->submit('new_password', ['password' => 'daisies and tulips']);
        $cleo->open('/sign-out', null);
        $other = new Visitor('Ada', $place->url);
        is($other->open('/sign-in')->submit('/do/sign_in', ['name' => 'ada@example.com', 'password' => 'daisies and tulips'])->url, "$place->url/", 'the new password works');
        is($place->errors(), '', 'nothing has gone wrong');
    } finally { proc_terminate($server, 9); proc_close($server); }
});

part('a new version', function () {
    $place = new Place();
    $place->run(['install.php', '--name=Garden', '--owner=Ada', '--email=ada@example.com', '--password=violets and roses', "--url=$place->url"]);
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
        curl_setopt_array($sent[$n], [CURLOPT_RETURNTRANSFER => true, CURLOPT_PROXY => '', CURLOPT_POST => true, CURLOPT_TIMEOUT => 60, CURLOPT_COOKIE => $cookie[1], CURLOPT_HTTPHEADER => ["Origin: $place->url", 'Accept: application/json'], CURLOPT_POSTFIELDS => http_build_query(['_form' => 1, 'kind' => 'post', 'text' => "Number $n"])]);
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
        is($place->errors(), '', 'nothing has gone wrong');
        $clean();
    });
}

if (isset($options['part'])) { echo "$checks $failures"; exit; }
foreach ($running as [$process, $output, $name]) {
    $said = stream_get_contents($output);
    proc_close($process);
    if (! preg_match('/^(.*?)(\d+) (\d+)$/s', $said, $match)) { $match = [1 => "FAILED $name ended early: $said\n", 2 => 0, 3 => 1]; }
    echo $match[1];
    $checks += $match[2];
    $failures += $match[3];
}
echo "$checks checks, $failures failures\n";
exit($failures ? 1 : 0);
