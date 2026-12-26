<?php
namespace Collective;

/**
 * Says in plain words why a database cannot be used, and at which field.
 *
 *     $problem = Databases::get('mysql')->explain('SQLSTATE[HY000] [1045] Access denied');
 *     [$problem->field, str_starts_with($problem->getMessage(), 'The user name or the password of the database is wrong.')]  →  ['user', true]
 *     Databases::get('mysql')->explain('Something else')->getMessage()  →  'The database server says: Something else'
 */
return function (string $message): Problem {
    return match (true) {
        str_contains($message, '[1045]') => new Problem(t('The user name or the password of the database is wrong. Many hosts put the name of your account in front of both, as in “account_name”.'), 'user'),
        str_contains($message, '[1044]'), str_contains($message, '1142') => new Problem(t('This user may not use this database.') . ' ' . Host::says('base'), 'user'),
        str_contains($message, '[1049]') => new Problem(t('There is no database with this name. Many hosts put the name of your account in front of it, as in “account_name”.') . ' ' . Host::says('base'), 'database'),
        str_contains($message, '[2002]') => new Problem(t('There is no database server at this address. Most hosts use “localhost”; others show the address next to the database.'), 'host'),
        default => new Problem(t('The database server says: {message}', ['message' => $message]), 'database'),
    };
};
