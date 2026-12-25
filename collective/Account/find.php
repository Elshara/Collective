<?php
namespace Collective;

/**
 * Finds an account by its e-mail address or its name, or returns null.
 *
 *     ada();
 *     Account::find('ADA@example.com')['screen_name']  →  'ada'
 *     Account::find('ada')['screen_name']  →  'ada'
 *     Account::find('nobody')  →  null
 */
return function (string $name): ?array {
    $name = trim($name);
    if ($name === '') { return null; }
    if ($name[0] === '@') { $name = substr($name, 1); }
    return Db::row('SELECT * FROM {account} WHERE ' . (str_contains($name, '@') ? 'email' : 'screen_name') . ' = ? LIMIT 1', [mb_substr($name, 0, 190)]) ?: null;
};
