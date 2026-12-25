<?php
namespace Collective;

/**
 * Lets somebody in who has been invited: the two follow each other, and the person joins the space.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'joining' => 'invite'], ada());
 *     Invitation::accept(['person' => ada()->id, 'place' => $space->id], ben());
 *     [ben()->isFriend(ada()->id), $space->roleOf(ben())]  →  [true, 'insider']
 */
return function (array $invitation, Person $person): void {
    $by = Thing::get((int) $invitation['person']);
    if ($by instanceof Person && $by->id !== $person->id) {
        Link::add($person->id, 'follows', $by->id); Link::add($by->id, 'follows', $person->id);
        $by->recount(); $person->recount();
    }
    $space = $invitation['place'] ? Thing::get((int) $invitation['place']) : null;
    if ($space instanceof Space && $by instanceof Person && $space->roleOf($by) !== null && $space->roleOf($person) === null && $space->joining !== 'pay') { $space->admit($person); }
};
