<?php
namespace Collective;

/**
 * Tries to use a database: signs in, checks how old it is, and makes a table. Returns how to connect, and what is wrong
 * or null. The network itself keeps the database that it has.
 *
 *     Database::try(Databases::get('mysql'), ['host' => '127.0.0.1:1', 'database' => 'x', 'user' => 'x'])[1] instanceof Problem  →  true
 *     Database::try(Databases::get('file'), [])[1]  →  null
 *     Database::isUsed()  →  true
 */
return function (Word $kind, array $values): array {
    $settings = $kind->settings($values);
    if (($problem = $kind->works()) !== '') { return [$settings, new Problem($problem, 'data')]; }
    try {
        $problem = Db::with($settings, static function () use ($settings): string {
            if (Db::isMysql()) {
                $version = (string) Db::value('SELECT VERSION()');
                $isMaria = stripos($version, 'mariadb') !== false;
                preg_match('/(\d+\.\d+)(?:\.\d+)?(?=-mariadb)/i', $version, $match) || preg_match('/^(\d+\.\d+)/', $version, $match);
                $least = $isMaria ? '10.3' : '5.7';
                if (version_compare($match[1] ?? '0', $least, '<')) { return t('The database server is {name} {version}, but version {least} or newer is needed.', ['name' => $isMaria ? 'MariaDB' : 'MySQL', 'version' => $match[1] ?? $version, 'least' => $least]); }
            }
            Db::pdo()->exec("CREATE TABLE $settings[prefix]install_test (id INT NOT NULL)");
            Db::pdo()->exec("DROP TABLE $settings[prefix]install_test");
            return '';
        });
        return [$settings, $problem === '' ? null : new Problem($problem, 'data')];
    } catch (\PDOException $e) { return [$settings, $kind->can('explain') ? $kind->explain($e->getMessage()) : new Problem($e->getMessage(), 'data')]; }
};
