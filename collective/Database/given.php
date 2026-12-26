<?php
namespace Collective;

/**
 * Finds a database that the host has prepared already. Many hosts with containers hand its address over in variables of
 * the environment. Returns the values for the fields of the database, or null.
 *
 *     Database::given(['DATABASE_URL' => 'mysql://ada:s%40crets@db.example.com:3307/garden?ssl=1'])  →  ['host' => 'db.example.com:3307', 'database' => 'garden', 'user' => 'ada', 'secret' => 's@crets', 'prefix' => 'co_']
 *     Database::given(['MYSQL_HOST' => 'db', 'MYSQL_DATABASE' => 'garden', 'MYSQL_USER' => 'ada', 'MYSQL_PASSWORD' => 'x'])['database']  →  'garden'
 *     Database::given(['DB_CONNECTION' => 'pgsql', 'DB_HOST' => 'db', 'DB_DATABASE' => 'garden'])  →  null
 *     Database::given([])  →  null
 */
return function (?array $environment = null): ?array {
    $environment ??= getenv() + array_filter($_SERVER, 'is_string');
    $of = static function (string ...$names) use ($environment): string {
        foreach ($names as $name) { if (($environment[$name] ?? '') !== '') { return (string) $environment[$name]; } }
        return '';
    };
    foreach (['DATABASE_URL', 'MYSQL_URL', 'MARIADB_URL', 'JAWSDB_URL', 'JAWSDB_MARIA_URL', 'CLEARDB_DATABASE_URL'] as $name) {
        if (! preg_match('@^(?:mysql2?|mariadb)://@i', $of($name)) || ! ($parts = parse_url($of($name))) || empty($parts['host'])) { continue; }
        return ['host' => $parts['host'] . (isset($parts['port']) ? ":$parts[port]" : ''), 'database' => rawurldecode(trim($parts['path'] ?? '', '/')), 'user' => rawurldecode($parts['user'] ?? ''), 'secret' => rawurldecode($parts['pass'] ?? ''), 'prefix' => 'co_'];
    }
    $database = $of('DB_DATABASE', 'DB_NAME', 'MYSQL_DATABASE', 'MYSQLDATABASE', 'MARIADB_DATABASE', 'MYSQL_ADDON_DB');
    $host = $of('DB_HOST', 'MYSQL_HOST', 'MYSQLHOST', 'MARIADB_HOST', 'MYSQL_ADDON_HOST');
    if ($database === '' || $host === '' || ! in_array($of('DB_CONNECTION'), ['', 'mysql', 'mariadb'], true)) { return null; }
    $port = $of('DB_PORT', 'MYSQL_PORT', 'MYSQLPORT', 'MARIADB_PORT', 'MYSQL_ADDON_PORT');
    return ['host' => $host . (ctype_digit($port) && ! str_contains($host, ':') ? ":$port" : ''), 'database' => $database, 'user' => $of('DB_USERNAME', 'DB_USER', 'MYSQL_USER', 'MYSQLUSER', 'MARIADB_USER', 'MYSQL_ADDON_USER'),
        'secret' => $of('DB_PASSWORD', 'MYSQL_PASSWORD', 'MYSQLPASSWORD', 'MARIADB_PASSWORD', 'MYSQL_ADDON_PASSWORD'), 'prefix' => 'co_'];
};
