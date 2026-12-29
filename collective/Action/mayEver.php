<?php
namespace Collective;

/**
 * Says whether somebody can ever do something with an idea, whichever it is: with one of their own, with one of a friend, or with all of them. It is asked before
 * anything is open, for what they could put into a toolbar.
 *
 *     $may = static fn (string $name, Person $person) => Action::mayEver(Actions::get($name), $person);
 *     [$may('pin', ada()), $may('suspend', ada()), $may('suspend', cora()), $may('like', ada()), $may('tag', ada())]  →  [true, false, true, true, true]
 */
return function (Word $action, Person $person): bool {
    if ($action->as) { $action = Actions::get((string) $action->as); }
    $depends = array_keys(array_filter(Roles::all(), static fn ($role) => $role->can('fits')));
    return in_array('owner', $person->rank(), true) || (bool) array_intersect((array) ($action->only ?: $action->who), [...$person->rank(), ...$person->id ? $depends : [], 'visitor']);
};
