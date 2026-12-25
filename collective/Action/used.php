<?php
namespace Collective;

/**
 * Returns when a person last did something with a thing, or null. Without a person: when anybody did.
 *
 *     $post = make('post', [], ben());
 *     Action::used(Actions::get('save'), $post, ada())  →  null
 *     Action::run('save', $post, [], ada());
 *     Action::used(Actions::get('save'), $post, ada()) >= time() - 5  →  true
 *     Action::run('edit', $post, ['text' => 'x'], ben());
 *     [Action::used(Actions::get('edit'), $post) !== null, Action::used(Actions::get('edit'), $post, ada())]  →  [true, null]
 */
return function (Word $action, Thing $thing, ?Person $person = null): ?int {
    if ($action->relation) { $when = Db::value('SELECT MAX(created) FROM {link} WHERE target = ? AND relation = ?' . ($person ? ' AND source = ?' : ''), array_merge([$thing->id, $action->relation], $person ? [$person->id] : [])); }
    else { $when = Db::value('SELECT MAX(happened) FROM {history} WHERE thing = ? AND action = ? AND undone = 0' . ($person ? ' AND person = ?' : ''), array_merge([$thing->id, $action->name], $person ? [$person->id] : [])); }
    return $when ? (int) $when : null;
};
