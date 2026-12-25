<?php
namespace Collective;

/**
 * Nobody changes the role of the owner, or of people with the same rank.
 *
 *     $role = Actions::get('role');
 *     [Action::fits($role, ben(), cora()), Action::fits($role, olivia(), cora()), Action::fits($role, cora(), olivia()), Action::fits($role, cora(), cora())]  →  [true, false, true, false]
 */
return function (Thing $thing, Person $person): bool {
    return $thing instanceof Person && $thing->origin === '' && count($thing->rank()) < count($person->rank());
};
