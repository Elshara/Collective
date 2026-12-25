<?php
/**
 * Runs the tests of the runtime: php test/runtime/run.php [part of a file name]
 *
 * They need nothing but PHP. Each uses a new SQLite database in the memory, so they touch neither the
 * configuration nor the database of the installation. To run them against MySQL or MariaDB, name a
 * database that may be emptied:
 *
 *   TEST_DSN='mysql:host=127.0.0.1;dbname=test;charset=utf8mb4' TEST_USER=… TEST_PASSWORD=… php test/runtime/run.php
 */
if (PHP_SAPI !== 'cli') { exit; }
error_reporting(E_ALL);
$directory = sys_get_temp_dir() . '/collective-test-' . getmypid();
mkdir($directory, 0700, true);
register_shutdown_function(static function () use ($directory) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) { $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
    rmdir($directory);
});
putenv('COLLECTIVE_CONFIG=' . $directory . '/config.php');
putenv('COLLECTIVE_FILES=' . $directory . '/files');
$_SERVER += array('HTTP_HOST' => 'network.example', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '192.0.2.1', 'REQUEST_METHOD' => 'GET');
require dirname(__DIR__, 2) . '/runtime/bootstrap.php';

$tests = array();
$failures = 0;
$checks = 0;

/** Registers a test. */
function test(string $name, callable $function): void {
    global $tests;
    $tests[] = array($name, $function);
}

/** Checks that two values are identical. */
function same($expected, $actual, string $what = ''): void {
    global $checks, $failures;
    $checks++;
    if ($expected === $actual) { return; }
    $failures++;
    $line = '';
    foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS) as $frame) { if (isset($frame['file']) && $frame['file'] !== __FILE__) { $line = basename($frame['file']) . ':' . $frame['line']; break; } }
    echo "  FAILED at $line" . ($what === '' ? '' : " ($what)") . "\n    expected: " . var_export($expected, true) . "\n    but got:  " . var_export($actual, true) . "\n";
}

function ok($condition, string $what = ''): void {
    same(true, (bool) $condition, $what);
}

/** Checks that something throws an exception of the given class. */
function throws(string $class, callable $function): void {
    try {
        $function();
    } catch (Throwable $e) {
        same(true, $e instanceof $class, 'threw ' . get_class($e) . ': ' . $e->getMessage());
        return;
    }
    same($class, 'nothing', 'was thrown');
}

/** Starts with an empty database and a fresh configuration. */
function fresh_network(): void {
    Collective_Config::reload();
    Collective_Config::override(array('installed' => true, 'url' => 'https://network.example', 'secret' => str_repeat('s', 43), 'cron_key' => 'cron', 'mail' => array('transport' => 'none'),
            'db' => array('dsn' => getenv('TEST_DSN') ?: 'sqlite::memory:', 'user' => (string) getenv('TEST_USER'), 'password' => (string) getenv('TEST_PASSWORD'), 'prefix' => 'unit_')));
    Collective_Db::connect(Collective_Config::get('db'));
    if (getenv('TEST_DSN')) { Collective_Schema::drop(); }
    Collective_Settings::forget();
    Collective_Schema::install();
    Collective_Request::prepare();
}

foreach (glob(__DIR__ . '/*Test.php') as $file) {
    if (isset($argv[1]) && stripos(basename($file), $argv[1]) === false) { continue; }
    require $file;
}
$start = microtime(true);
foreach ($tests as list($name, $function)) {
    $before = $failures;
    try {
        $function();
    } catch (Throwable $e) {
        $failures++;
        echo '  ' . get_class($e) . ': ' . $e->getMessage() . ' at ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString() . "\n";
    }
    if ($failures > $before) { echo "FAILED: $name\n"; }
}
printf("%d tests, %d checks, %d failures in %.1f s\n", count($tests), $checks, $failures, microtime(true) - $start);
exit($failures ? 1 : 0);
