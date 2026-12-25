<?php
namespace Collective;

/**
 * Notes that a person has seen the notices: all of them, those about one thing, or a single one.
 *
 *     $a = make('post', [], ada()); $b = make('post', [], ada()); Action::run('like', $a, [], ben()); Action::run('like', $b, [], ben());
 *     Notice::seen(ada(), $a)  →  1
 *     Notice::count(ada())  →  1
 */
return function (Person $person, ?Thing $thing = null, int $id = 0): int {
    if (! $person->id) { return 0; }
    $where = $thing ? ' AND thing = ?' : ($id ? ' AND id = ?' : '');
    $changed = Db::exec("UPDATE {notice} SET seen = ? WHERE person = ? AND seen = 0$where", array_merge([time(), $person->id], $thing ? [$thing->id] : ($id ? [$id] : [])));
    if ($changed) { Pulse::beat($person); }
    return $changed;
};
