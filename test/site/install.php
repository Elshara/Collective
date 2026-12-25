<?php
/**
 * Sets up networks through install.php as people do, with everything that can go wrong on the way.
 *
 *   php test/site/install.php
 *       uses SQLite only
 *
 *   php test/site/install.php --host=127.0.0.1:3306 --name=DATABASE --user=USER --password=PASSWORD
 *       uses this empty MySQL or MariaDB database as well. The tables with the prefix "try_" are removed afterwards
 *
 * The parts do not depend on each other and run at the same time, each in a process of its own (--part=NAME).
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
require __DIR__ . '/Visitor.php';
require __DIR__ . '/TemporaryNetwork.php';

$options = getopt('', array('host:', 'name:', 'user:', 'password:', 'part:'));
$checks = $failures = 0;
$processes = array();
function ok($condition, $what) {
    global $checks, $failures;
    $checks++;
    if (! $condition) { $failures++; echo "FAILED $what\n"; }
}

/** Runs a part and reports what stopped it; without --part, starts a process for it. */
function part($name, $function) {
    global $failures, $options, $processes;
    if (! isset($options['part'])) {
        $command = array(PHP_BINARY, __FILE__, "--part=$name");
        foreach ($options as $key => $value) { $command[] = "--$key=$value"; }
        $process = proc_open($command, array(1 => array('pipe', 'w'), 2 => array('redirect', 1)), $pipes);
        $processes[] = array($process, $pipes[1]);
        return;
    }
    if ($options['part'] !== $name) { return; }
    $before = $failures;
    $start = microtime(true);
    try {
        $function();
    } catch (Throwable $e) {
        $failures++;
        echo "FAILED $name: ", $e->getMessage(), ' (line ', $e->getLine(), ")\n";
    }
    if ($failures === $before) { printf("ok     %-34s %.1f s\n", $name, microtime(true) - $start); }
}

const PERSON = array('name' => 'Garden <Friends> & "Co"', 'owner' => 'Olivia Owner', 'email' => 'owner@example.com', 'password' => 'correct horse', 'timezone' => 'Europe/Berlin', 'locale' => 'de_DE');

part('a website without a network', function () {
    $network = new TemporaryNetwork();
    $visitor = new Visitor('Somebody', $network->startWithoutInstalling());
    $visitor->open('/');
    ok(substr($visitor->url, -12) === '/install.php', 'every address leads to the installer');
    ok($visitor->sees('Your server is ready') === $visitor, 'the server is checked');
    $visitor->open('/collective-rewrite-test');
    ok($visitor->body === 'rewriting works', 'the test of the rewrite rules is answered before the installation');
    $visitor->open('/cron.php', 503);
    $network->end();
});

part('SQLite', function () {
    $network = new TemporaryNetwork();
    $visitor = new Visitor('Olivia', $network->startWithoutInstalling());
    $visitor->open('/install.php');
    $visitor->submit('form', array('kind' => 'sqlite', 'password' => 'short', 'email' => 'nobody') + PERSON);
    $visitor->sees('The password needs at least 8 characters');
    $visitor->sees('Enter your e-mail address');
    ok($visitor->find('//input[@name="name"]')[0]->getAttribute('value') === PERSON['name'], 'what has been typed is kept');
    ok($visitor->find('//input[@name="password"]')[0]->getAttribute('value') === '', 'passwords are not sent back');
    ok($visitor->find('//option[@selected and @value="Europe/Berlin"]') && $visitor->find('//option[@selected and @value="de_DE"]'), 'time zone and language are kept');
    ok(empty($network->config()['installed']), 'nothing is installed yet');

    $visitor->submit('form', array('kind' => 'sqlite') + PERSON);
    $visitor->sees('Your network is ready');
    $visitor->sees('cron.php?key=');
    ok(! empty($network->config()['installed']) && strlen($network->config()['secret']) >= 32, 'the settings are saved');
    ok((fileperms($network->directory() . '/config.php') & 0077) === 0, 'other users of the server cannot read the settings');

    $visitor->open('/');
    $visitor->sees('Garden <Friends> & "Co"');
    $guest = new Visitor('Guest', $visitor->origin);
    $guest->open('/install.php', 404);
    $guest->doesNotSee('cron.php?key=');
    $guest->post('/install.php', array('kind' => 'sqlite', 'email' => 'thief@example.com') + PERSON, 404);
    ok(! $network->problems(), 'nothing was logged: ' . implode("\n", $network->problems()));
    $network->end();
});

part('an unfinished installation', function () {
    $network = new TemporaryNetwork();
    $visitor = new Visitor('Olivia', $network->startWithoutInstalling());
    $visitor->open('/install.php');
    $visitor->submit('form', array('kind' => 'sqlite') + PERSON);
    // As if the host had stopped the request before its end
    $path = $network->directory() . '/config.php';
    file_put_contents($path, str_replace(array("'installed' => true", "'started' => false"), array("'installed' => false", "'started' => true"), file_get_contents($path)));
    clearstatcache();
    sleep(3); // PHP may keep the old settings in memory for two seconds
    $visitor->open('/install.php');
    $visitor->submit('form', array('kind' => 'sqlite') + PERSON);
    $visitor->sees('Your network is ready');
    $network->end();
});

part('a folder of a website', function () {
    $network = new TemporaryNetwork();
    $code = 'require ' . var_export(dirname(__DIR__, 2) . '/runtime/bootstrap.php', true) . '; $_SERVER["SCRIPT_NAME"] = "/community/install.php"; $_SERVER["HTTP_HOST"] = "www.example.com"; Collective_InstallPage::run();';
    putenv('COLLECTIVE_CONFIG=/nonexistent/config.php');
    $page = shell_exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($code) . ' 2>&1');
    putenv('COLLECTIVE_CONFIG');
    ok(strpos($page, 'community.example.com') !== false && strpos($page, '<form') === false, 'explains that an own address is needed');
});

if (isset($options['host'])) {
    $database = array('kind' => 'mysql', 'db_host' => $options['host'], 'db_name' => $options['name'], 'db_user' => $options['user'], 'db_password' => $options['password'], 'db_prefix' => 'try_');
    $connect = function () use ($options) {
        list($host, $port) = explode(':', $options['host']) + array(1 => 3306);
        return new PDO("mysql:host=$host;port=$port;dbname=$options[name];charset=utf8mb4", $options['user'], $options['password']);
    };
    $clean = function () use ($connect) {
        $connection = $connect();
        foreach ($connection->query("SHOW TABLES LIKE 'try\\_%'")->fetchAll(PDO::FETCH_COLUMN) as $table) { $connection->exec("DROP TABLE `$table`"); }
    };
    part('MySQL or MariaDB', function () use ($database, $clean) {
        $clean();
        $network = new TemporaryNetwork();
        $visitor = new Visitor('Olivia', $network->startWithoutInstalling());
        $visitor->open('/install.php');
        $visitor->submit('form', array('db_password' => 'wrong') + $database + PERSON);
        $visitor->sees('The user name or the password of the database is wrong');
        $visitor->submit('form', array('db_name' => 'there_is_no_such_database') + $database + PERSON);
        ok(preg_match('/may not use this database|no database with this name/', $visitor->text()), 'explains a wrong name of the database');
        $visitor->submit('form', array('db_host' => '127.0.0.1:1') + $database + PERSON);
        $visitor->sees('There is no database server at this address');
        $visitor->submit('form', $database + PERSON);
        $visitor->sees('Your network is ready');

        // A second network must not overwrite the first one
        $other = new TemporaryNetwork();
        $second = new Visitor('Ada', $other->startWithoutInstalling());
        $second->open('/install.php');
        $second->submit('form', $database + PERSON);
        $second->sees('This database already contains a network');
        $other->end();
        $network->end();
        $clean();
    });
    part('a database on another server', function () use ($database) {
        $network = new TemporaryNetwork();
        $visitor = new Visitor('Stranger', $network->startWithoutInstalling());
        $visitor->open('/install.php');
        $visitor->submit('form', array('db_host' => '203.0.113.7') + $database + PERSON);
        $visitor->sees('The database is on another server');
        ok(count($visitor->find('//input[@name="code"]')) === 1, 'asks for the code');
        $file = $network->directory() . '/install-code.php';
        ok(is_file($file) && preg_match('/Code: \w{10}/', file_get_contents($file)), 'the code is in a file');
        ok(empty($network->config()['installed']), 'nothing is installed');
        $network->end();
    });
}
if (isset($options['part'])) { echo "$checks $failures"; exit; }
foreach ($processes as list($process, $output)) {
    $text = stream_get_contents($output);
    proc_close($process);
    if (! preg_match('/^(.*?)(\d+) (\d+)$/s', $text, $match)) { $match = array(1 => "FAILED a part ended early: $text\n", 2 => 0, 3 => 1); }
    echo $match[1];
    $checks += $match[2];
    $failures += $match[3];
}
echo $failures ? "\n$failures of $checks checks FAILED\n" : "\n$checks checks, all passed\n";
exit($failures ? 1 : 0);
