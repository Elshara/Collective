<?php
namespace Collective;

/**
 * Returns the person who belongs to an account. The first time, the person is made from what the account contains.
 *
 *     Db::insert('account', ['screen_name' => 'dora', 'email' => 'dora@example.com', 'full_name' => 'Dora', 'created' => time(), 'updated' => time()]);
 *     Person::of('dora')->title  →  'Dora'
 *     Person::of('dora')->id === Person::of('DORA')->id  →  true
 *     Person::of('nobody-at-all')  →  null
 */
return function (string $account): ?Person {
    $person = Thing::called('person', $account);
    if ($person instanceof Person) { return $person; }
    $row = Db::row('SELECT * FROM {account} WHERE screen_name = ?', [$account]);
    if (! $row) { return null; }
    Db::lock("person $account", 10);
    try {
        $person = Thing::called('person', $row['screen_name']) ?? Thing::make('person', ['name' => $row['screen_name'], 'title' => trim((string) $row['full_name']) ?: $row['screen_name'],
                'picture' => (string) $row['picture'], 'text' => nl2br(htmlspecialchars((string) $row['description']), false), 'city' => (string) $row['location'], 'country' => $row['country'],
                'created' => (int) $row['created'], 'published' => (int) $row['created'], 'active' => (int) $row['last_seen']], Person::guest())->save();
    } finally {
        Db::unlock("person $account");
    }
    return $person;
};
