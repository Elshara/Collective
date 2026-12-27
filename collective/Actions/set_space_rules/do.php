<?php
namespace Collective;

/**
 * Keeps one permission in a space.
 *
 *     $space = make('space', ['title' => 'Gardeners'], ada());
 *     $decide = fn ($what, $who) => Action::run('set_space_rules', $space, ['role' => 'insider', 'kind' => 'photo', 'what' => $what, 'verdict' => 'allow'], $who)->isGood();
 *     [$decide('pin', ada()), $space->rules]  →  [true, ['insider' => ['pin' => ['photo' => 'allow']]]]
 *     [$decide('suspend', ada()), $decide('tag', ben())]  →  [false, false]
 */
return function (Idea $space, array $values, Person $person, Outcome $outcome): void {
    $space->rules = Rule::with((array) $space->rules, $values['role'], $values['what'], $values['kind'], $values['verdict'] === 'usual' ? '' : $values['verdict']) ?: null;
    Person::forgetRoles();
};
