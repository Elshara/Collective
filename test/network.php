<?php
/**
 * A temporary network for tests: an empty SQLite database in the memory and a folder that disappears afterwards. With
 * TEST_DSN, TEST_USER and TEST_PASSWORD, the tests use a MySQL or MariaDB database instead, where they empty the tables
 * whose names begin with TEST_PREFIX (unit_).
 */
$directory = sys_get_temp_dir() . '/collective-test-' . getmypid();
mkdir($directory, 0700, true);
register_shutdown_function(static function () use ($directory) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) { $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname()); }
    rmdir($directory);
});
putenv('COLLECTIVE_CONFIG=' . $directory . '/config.php');
putenv('COLLECTIVE_FILES=' . $directory . '/files');
$_SERVER = array('HTTP_HOST' => 'network.example', 'REQUEST_URI' => '/', 'REMOTE_ADDR' => '192.0.2.1', 'REQUEST_METHOD' => 'GET', 'HTTPS' => 'on') + $_SERVER;
require_once dirname(__DIR__) . '/runtime/bootstrap.php';

/** Starts with an empty database and a fresh configuration. */
function fresh_network(): void {
    Collective_Config::reload();
    Collective_Config::override(array('installed' => true, 'url' => 'https://network.example', 'secret' => str_repeat('s', 43), 'cron_key' => 'cron', 'mail' => array('transport' => 'none'),
            'db' => array('dsn' => getenv('TEST_DSN') ?: 'sqlite::memory:', 'user' => (string) getenv('TEST_USER'), 'password' => (string) getenv('TEST_PASSWORD'), 'prefix' => getenv('TEST_PREFIX') ?: 'unit_')));
    Collective_Db::connect(Collective_Config::get('db'));
    if (getenv('TEST_DSN')) { Collective_Schema::drop(); }
    Collective_Settings::forget();
    Collective_Schema::install();
    Collective_Request::prepare();
}
