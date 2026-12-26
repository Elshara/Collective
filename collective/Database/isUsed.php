<?php
namespace Collective;

/**
 * Whether there is a network in a database already; without settings, in the one that is in use.
 *
 *     Database::isUsed()  →  true
 *     is_file($path = Config::privatePath('empty.sqlite')) || is_dir(dirname($path)) || mkdir(dirname($path), 0700, true);
 *     Database::isUsed(['dsn' => 'sqlite:empty.sqlite'])  →  false
 */
return function (?array $settings = null): bool {
    if ($settings) { return Db::with($settings, static fn () => Database::isUsed()); }
    try { return (bool) Db::value('SELECT 1 FROM {account} LIMIT 1'); } catch (\PDOException) { return false; }
};
