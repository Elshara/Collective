<?php
namespace Collective;

/**
 * Returns what somebody has begun to answer and not finished yet, the newest first: ['code', 'title', 'action'].
 *
 *     Person::current(ada()); $wizard = Wizard::of(Actions::get('invite_friends')); $wizard->sent = ['emails' => 'ben@example.com']; $wizard->keep();
 *     array_column(Wizard::waiting(ada()), 'action', 'code') === [$wizard->code => 'invite_friends']  →  true
 *     [Wizard::waiting(ada(), 'shape'), Wizard::waiting(ben())]  →  [[], []]
 */
return function (Person $person, string $action = ''): array {
    if (! $person->id) { return []; }
    $waiting = [];
    foreach (Db::all('SELECT code, title, data FROM {pass} WHERE person = ? AND type = \'walk\' AND expires > ? ORDER BY used DESC, id DESC LIMIT 20', [$person->id, time()]) as $row) {
        $kept = json_decode((string) $row['data'], true);
        if (! empty($kept['sent']) && Actions::exists((string) ($kept['action'] ?? '')) && ($action === '' || $kept['action'] === $action)) { $waiting[] = ['code' => $row['code'], 'title' => $row['title'], 'action' => $kept['action']]; }
    }
    return $waiting;
};
