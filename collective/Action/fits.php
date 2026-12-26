<?php
namespace Collective;

/**
 * Returns whether an action can be offered to a person: it is made for this kind of thing, it makes sense now, and the
 * person may do it.
 *
 *     $post = make('post');
 *     [Action::fits(Actions::get('edit'), $post, ada()), Action::fits(Actions::get('edit'), $post, ben())]  →  [true, false]
 *     Action::fits(Actions::get('restore'), $post, ada())  →  false
 *     Action::fits(Actions::get('join'), $post, ben())  →  false
 */
return function (Word $action, ?Thing $thing = null, ?Person $person = null): bool {
    $person ??= Person::current();
    if (! $thing) { return $person->may($action->name); }
    $kinds = (array) $action->kinds;
    if (! in_array($thing->kind, $kinds, true) && ! in_array($thing->word()->group, $kinds, true) && ! in_array('*', $kinds, true)) { return false; }
    if (! in_array($thing->state, (array) ($action->states ?? ['public', 'draft', 'waiting', 'scheduled', 'hidden', 'away']), true)) { return false; }
    if ($action->where && ! Condition::all((array) $action->where, Thing::reader($thing))) { return false; }
    // A button that somebody has made is for the things of this person, or for the space in which it is
    if ($action->thing && ! $action->isShared) {
        $maker = Thing::get((int) $action->person);
        if (! $maker instanceof Person || ! in_array('administrator', $maker->rank(), true) && $maker->id !== $thing->person && (! $action->place || $action->place !== $thing->place)) { return false; }
    }
    if ($action->can('fits') && ! $action->fits($thing, $person)) { return false; }
    return $person->may($action->name, $thing);
};
