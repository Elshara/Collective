<?php
namespace Collective;

/**
 * Finds out whether a file can hold the data of a network here: PHP knows how, the file is on a disk of this server, and
 * two pages that write at the same time wait for each other. Returns what is in the way, or ''.
 *
 *     Databases::get('file')->works()  →  ''
 *     Databases::get('file')->works(NF_APP_BASE . '/index.php/data')  →  'The folder for the data cannot be written.'
 */
return function (?string $folder = null): string {
    if (! in_array('sqlite', Database::drivers(), true)) { return t('This host cannot keep the data in a file, because a part of PHP is missing.') . ' ' . Host::says('part', ['name' => 'pdo_sqlite']); }
    $folder ??= dirname(Config::privatePath('test'));
    if (is_dir($folder) && Database::isRemote($folder)) { return t('This host keeps its files on another computer, where several pages at once could damage the data.'); }
    if (! is_dir($folder) && ! @mkdir($folder, 0700, true) || ! is_writable($folder)) { return t('The folder for the data cannot be written.'); }
    $path = $folder . '/try-' . bin2hex(random_bytes(6));
    $problem = '';
    try {
        $open = static fn () => new \PDO("sqlite:$path", null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_TIMEOUT => 0]);
        $one = $open();
        if (version_compare((string) $one->query('SELECT sqlite_version()')->fetchColumn(), '3.24', '<')) { $problem = t('The program for files with data (SQLite) is too old on this host.'); }
        elseif ($one->query('PRAGMA journal_mode = WAL')->fetchColumn() !== 'wal') { $problem = t('This host cannot let several pages read and write a file with data at the same time.'); }
        else {
            $one->exec('CREATE TABLE test (id INTEGER)');
            $two = $open();
            $one->exec('BEGIN IMMEDIATE');
            $one->exec('INSERT INTO test VALUES (1)');
            try { $two->exec('BEGIN IMMEDIATE'); $problem = t('On this host, pages that write at the same time do not wait for each other.'); } catch (\PDOException) { }
            $one->exec('COMMIT');
            if ($problem === '' && (int) $two->query('SELECT COUNT(*) FROM test')->fetchColumn() !== 1) { $problem = t('On this host, a page does not see what another one has written.'); }
        }
    } catch (\PDOException $e) { $problem = t('A file with data cannot be used here: {why}', ['why' => $e->getMessage()]); }
    $one = $two = null;
    foreach (['', '-wal', '-shm', '-journal'] as $end) { if (is_file($path . $end)) { unlink($path . $end); } }
    return $problem;
};
