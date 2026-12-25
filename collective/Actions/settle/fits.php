<?php
namespace Collective;

/**
 * Only something that has been reported can be settled.
 *
 *     $post = make('post', [], ada());
 *     Action::fits(Actions::get('settle'), $post, cora())  →  false
 *     Action::run('report', $post, ['why' => 'spam'], ben());
 *     Action::fits(Actions::get('settle'), $post, cora())  →  true
 */
return function (Thing $thing, Person $person): bool {
    return (bool) Db::value('SELECT id FROM {link} WHERE target = ? AND relation = \'reports\' AND value <> \'settled\' LIMIT 1', [$thing->id]);
};
