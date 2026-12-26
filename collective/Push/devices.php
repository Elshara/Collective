<?php
namespace Collective;

/**
 * Returns the devices on which a person wants to hear from the network: those on which they are still signed in.
 *
 *     Db::insert('account_session', ['id' => 'phone', 'screen_name' => 'ada', 'expires' => time() + 60]);
 *     Push::add(ada(), 'phone', ['endpoint' => 'https://push.example/1', 'p256dh' => 'x', 'auth' => 'y'], 'Firefox on Android');
 *     array_column(Push::devices(ada()), 'title')  →  ['Firefox on Android']
 *     Db::exec('DELETE FROM {account_session} WHERE id = \'phone\'');
 *     Push::devices(ada())  →  []
 */
return function (Person $person): array {
    return array_map(static fn ($row) => ['data' => (array) json_decode((string) $row['data'], true)] + $row, Db::all('SELECT p.id, p.title, p.data, p.session, p.created, p.used FROM {pass} p JOIN {account_session} s ON s.id = p.session WHERE p.person = ? AND p.type = \'device\' AND s.expires > ? ORDER BY p.id', [$person->id, time()]));
};
