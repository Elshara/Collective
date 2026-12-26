<?php
namespace Collective;

/**
 * Returns whether an action can be offered to a person: it is made for this kind of idea, it makes sense now, and the
 * person may do it.
 *
 *     $post = make('post');
 *     [Action::fits(Actions::get('edit'), $post, ada()), Action::fits(Actions::get('edit'), $post, ben())]  →  [true, false]
 *     Action::fits(Actions::get('restore'), $post, ada())  →  false
 *     Action::fits(Actions::get('join'), $post, ben())  →  false
 */
return function (Word $action, ?Idea $idea = null, ?Person $person = null): bool {
    $person ??= Person::current();
    if (! $idea) { return $person->may($action->name); }
    $kinds = (array) $action->kinds;
    if (! in_array($idea->kind, $kinds, true) && ! in_array($idea->word()->group, $kinds, true) && ! in_array('*', $kinds, true)) { return false; }
    if (! in_array($idea->state, (array) ($action->states ?? ['public', 'draft', 'waiting', 'scheduled', 'hidden', 'away']), true)) { return false; }
    if ($action->where && ! Condition::all((array) $action->where, Idea::reader($idea))) { return false; }
    // A button that somebody has made is for the ideas of this person, or for the space in which it is
    if ($action->idea && ! $action->isShared) {
        $maker = Idea::get((int) $action->person);
        if (! $maker instanceof Person || ! in_array('administrator', $maker->rank(), true) && $maker->id !== $idea->person && (! $action->place || $action->place !== $idea->place)) { return false; }
    }
    if ($action->can('fits') && ! $action->fits($idea, $person)) { return false; }
    return $person->may($action->name, $idea);
};
