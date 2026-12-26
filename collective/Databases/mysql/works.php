<?php
namespace Collective;

/**
 * Finds out whether PHP can talk to MySQL and MariaDB here. Returns what is in the way, or ''.
 *
 *     Databases::get('mysql')->works() === ''  →  in_array('mysql', Database::drivers(), true)
 */
return function (): string {
    return in_array('mysql', Database::drivers(), true) ? '' : t('PHP cannot talk to databases here, because a part of it is missing.') . ' ' . Host::says('part', ['name' => 'pdo_mysql']);
};
