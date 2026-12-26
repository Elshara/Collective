<?php
namespace Collective;

/**
 * Notes that a person has seen the notices: all of them, those about one thing and what people have written about it, or a single one.
 *
 *     $a = make('post', [], ada()); $b = make('post', [], ada()); Action::run('like', $a, [], ben()); Action::run('like', $b, [], ben());
 *     Notice::seen(ada(), $a)  →  1
 *     Notice::count(ada())  →  1
 *     Action::run('reply', $a, ['text' => 'Fine'], ben());
 *     [Notice::count(ada()), Notice::seen(ada(), $a)]  →  [2, 1]
 */
return function (Person $person, ?Thing $thing = null, int $id = 0): int {
    if (! $person->id) { return 0; }
    $where = $thing ? ' AND (thing = ? OR thing IN (SELECT id FROM {thing} WHERE root = ?))' : ($id ? ' AND id = ?' : '');
    $changed = Db::exec("UPDATE {notice} SET seen = ? WHERE person = ? AND seen = 0$where", array_merge([time(), $person->id], $thing ? [$thing->id, $thing->id] : ($id ? [$id] : [])));
    if ($changed) { Pulse::beat($person); }
    return $changed;
};
