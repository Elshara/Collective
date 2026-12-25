<?php
namespace Collective;

/**
 * Keeps the permissions of one role in a space.
 *
 *     $space = make('space', ['title' => 'Gardeners'], ada());
 *     Action::run('set_space_rules', $space, ['role' => 'insider', 'kind' => 'photo', 'rules' => ['pin' => 'allow', 'feature' => 'allow']], ada())->isGood()  →  true
 *     $space->rules  →  ['insider' => ['pin' => ['photo' => 'allow']]]
 *     Action::run('set_space_rules', $space, ['role' => 'insider', 'kind' => '*', 'rules' => ['pin' => 'allow']], ben())->isGood()  →  false
 */
return function (Thing $space, array $values, Person $person, Outcome $outcome): void {
    [$role, $kind] = [(string) ($values['role'] ?? ''), (string) ($values['kind'] ?? '*') ?: '*'];
    if (! isset(Rule::roles(true)[$role]) || $kind !== '*' && ! Kinds::exists($kind)) { throw new Problem(t('This page does not exist.'), '', 404); }
    $space->rules = Rule::with((array) $space->rules, $role, $kind, (array) $values['rules']) ?: null;
    Person::forgetRoles();
    $outcome->go = $space->url() . "/rules/$role" . ($kind === '*' ? '' : "?kind=$kind");
};
