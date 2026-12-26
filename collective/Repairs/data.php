<?php
namespace Collective;

return ['title' => 'The database has moved, or has a new password', 'about' => 'Enter only what has changed.', 'button' => 'Connect', 'order' => 3,
    'fields' => array_map(static fn ($facts) => array_diff_key($facts, ['required' => 1, 'default' => 1]), (array) Databases::get('mysql')->fields),
    'fits' => static fn (string $address): bool => str_starts_with((string) Config::get('db.dsn'), 'mysql:'),
    'do' => static function (array $values): string {
        $was = (array) Config::get('db');
        $part = static fn (string $name) => preg_match("/\b$name=([^;]*)/", (string) $was['dsn'], $match) ? $match[1] : '';
        $host = $part('unix_socket') ?: $part('host') . ($part('port') === '' ? '' : ':' . $part('port'));
        $kind = Databases::get('mysql');
        [$settings, $problem] = Database::try($kind, array_filter($values, static fn ($value) => $value !== null && $value !== '') + ['host' => $host, 'database' => $part('dbname'), 'user' => $was['user'], 'secret' => $was['password'], 'prefix' => $was['prefix']]);
        if ($problem) { throw $problem; }
        if (! Database::isUsed($settings)) { throw new Problem(t('This database can be reached, but there is no network in it.'), 'database'); }
        Config::save(['db' => $settings]);
        Db::disconnect();
        return t('The network has its data again.');
    }];
