<?php
namespace Collective;

/**
 * Makes a member a guide or a host of the space, or a member again.
 *
 *     $space = make('space', [], ada()); $space->admit(ben());
 *     Action::run('appoint', ben(), ['place' => $space->id, 'as' => 'guide'], ada());
 *     [$space->roleOf(ben()), ben()->may('hide', make('post', ['place' => $space->id], ada()))]  →  ['guide', true]
 *     Action::run('appoint', ben(), ['place' => $space->id, 'as' => 'host'], ben())->isGood()  →  false
 */
return function (Person $guest, array $values, Person $person): void {
    $space = Space::led((int) $values['place'], $person);
    if (! array_intersect(['host', 'administrator'], $person->roles($space))) { throw new Problem(t('Only hosts can do this.'), '', 403); }
    $space->admit($guest, $values['as'] === 'insider' ? '' : (string) $values['as']);
};
