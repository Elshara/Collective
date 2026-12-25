<?php
namespace Collective;

/**
 * Returns whether something is "on" that can be switched on and off: liked, followed, pinned.
 *
 *     $post = make('post', ['pinned' => 1]); Person::current(ben()); Link::add(ben()->id, 'saves', $post->id);
 *     [Action::isOn(Actions::get('save'), $post), Action::isOn(Actions::get('like'), $post), Action::isOn(Actions::get('pin'), $post)]  →  [true, false, true]
 */
return function (Word $action, Thing $thing, ?Person $person = null): bool {
    if ($action->switch) { return (bool) $thing->{$action->switch}; }
    return $action->relation && Link::exists(($person ?? Person::current())->id, (string) $action->relation, $thing->id);
};
