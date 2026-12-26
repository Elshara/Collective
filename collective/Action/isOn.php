<?php
namespace Collective;

/**
 * Returns whether something is "on" that can be switched on and off: liked, followed, pinned.
 *
 *     $post = make('post', ['pinned' => 1]); Person::current(ben()); Link::add(ben()->id, 'saves', $post->id);
 *     [Action::isOn(Actions::get('save'), $post), Action::isOn(Actions::get('like'), $post), Action::isOn(Actions::get('pin'), $post)]  →  [true, false, true]
 *     Action::isOn(Actions::get('tick'), make('step', ['done' => 3600]))  →  true
 */
return function (Word $action, Idea $idea, ?Person $person = null): bool {
    if ($action->switch instanceof \Closure) { return ($action->switch)($idea); }
    if ($action->switch) { return (bool) $idea->{$action->switch}; }
    return $action->relation && Link::exists(($person ?? Person::current())->id, (string) $action->relation, $idea->id);
};
