<?php
namespace Collective;

/**
 * Returns the account with which a person signs in: e-mail address, time of the last visit and so on. People from other
 * networks have none. The password is left out.
 *
 *     ada()->account()['email']  →  'ada@example.com'
 *     Person::guest()->account()  →  null
 */
return function (Person $person): ?array {
    if (! $person->id || $person->origin !== '') { return null; }
    $row = Db::row('SELECT * FROM {account} WHERE screen_name = ?', [$person->name]);
    if ($row) { unset($row['password'], $row['upload_token']); }
    return $row ?: null;
};
