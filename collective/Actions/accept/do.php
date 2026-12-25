<?php
namespace Collective;

/**
 * Lets people in who have asked.
 *
 *     $space = make('space', ['joining' => 'ask'], ada()); Action::run('join', $space, [], ben());
 *     Action::run('accept', ben(), ['place' => $space->id], cora());
 *     $space->roleOf(ben())  →  'insider'
 *     Action::run('accept', cora(), ['place' => $space->id], ben())->isGood()  →  false
 */
return function (Person $guest, array $values, Person $person): void {
    Space::led((int) $values['place'], $person)->admit($guest);
};
