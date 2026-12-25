<?php
namespace Collective;

/**
 * Returns how many notices a person has not seen yet.
 *
 *     $post = make('post', [], ada()); Action::run('like', $post, [], ben()); Action::run('reply', $post, ['text' => 'x'], ben());
 *     Notice::count(ada())  →  2
 *     Notice::seen(ada());
 *     Notice::count(ada())  →  0
 */
return function (Person $person): int {
    return $person->id ? (int) Db::value('SELECT COUNT(*) FROM {notice} WHERE person = ? AND seen = 0', [$person->id]) : 0;
};
