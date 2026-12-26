<?php
namespace Collective;

/**
 * Says how to connect with a server.
 *
 *     Databases::get('mysql')->settings(['host' => 'db.example.com:3307', 'database' => 'garden', 'user' => 'ada', 'secret' => 'x', 'prefix' => 'co_'])  →  ['dsn' => 'mysql:host=db.example.com;port=3307;dbname=garden;charset=utf8mb4', 'user' => 'ada', 'password' => 'x', 'prefix' => 'co_']
 *     Databases::get('mysql')->settings(['host' => '/run/mysqld.sock', 'database' => 'garden;x', 'user' => 'ada'])['dsn']  →  'mysql:unix_socket=/run/mysqld.sock;dbname=gardenx;charset=utf8mb4'
 */
return function (array $values): array {
    $plain = static fn (string $name, string $usual = '') => str_replace(';', '', trim((string) ($values[$name] ?? ''))) ?: $usual;
    $host = $plain('host', 'localhost');
    $port = preg_match('/^(.+):(\d+)$/', $host, $match) ? $match[2] : '';
    if ($port !== '') { $host = $match[1]; }
    return ['dsn' => ($host[0] === '/' ? "mysql:unix_socket=$host" : "mysql:host=$host" . ($port === '' ? '' : ";port=$port")) . ';dbname=' . $plain('database') . ';charset=utf8mb4',
        'user' => $plain('user'), 'password' => (string) ($values['secret'] ?? ''), 'prefix' => preg_replace('/\W+/', '', $plain('prefix'))];
};
