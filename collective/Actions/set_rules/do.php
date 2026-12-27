<?php
namespace Collective;

/**
 * Keeps one permission of the network.
 *
 *     $decide = fn ($verdict, $who) => Action::run('set_rules', null, ['role' => 'member', 'kind' => 'photo', 'what' => 'pin', 'verdict' => $verdict], $who)->isGood();
 *     [$decide('allow', cora()), Rule::all()]  →  [true, ['member' => ['pin' => ['photo' => 'allow']]]]
 *     [$decide('usual', cora()), Rule::all()]  →  [true, []]
 *     $decide('allow', ben())  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    Setting::change(['rules' => Rule::with(Rule::all(), $values['role'], $values['what'], $values['kind'], $values['verdict'] === 'usual' ? '' : $values['verdict'])], $outcome);
    Person::forgetRoles();
};
