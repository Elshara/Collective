<?php
namespace Collective;

/**
 * Keeps the permissions of one role.
 *
 *     Action::run('set_rules', null, ['role' => 'member', 'kind' => 'photo', 'rules' => ['pin' => 'allow', 'like' => 'never']], cora())->isGood()  →  true
 *     Rule::all()  →  ['member' => ['pin' => ['photo' => 'allow'], 'like' => ['photo' => 'never']]]
 *     Action::run('set_rules', null, ['role' => 'member', 'kind' => 'photo', 'rules' => ['pin' => 'allow']], cora());
 *     Rule::all()  →  ['member' => ['pin' => ['photo' => 'allow']]]
 *     Action::run('set_rules', null, ['role' => 'member', 'kind' => '*', 'rules' => ['pin' => 'allow']], ben())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    [$role, $kind] = [(string) ($values['role'] ?? ''), (string) ($values['kind'] ?? '*') ?: '*'];
    if (! isset(Rule::roles()[$role]) || $kind !== '*' && ! Kinds::exists($kind)) { throw new Problem(t('This page does not exist.'), '', 404); }
    Setting::change(['rules' => Rule::with(Rule::all(), $role, $kind, (array) $values['rules'])], $outcome);
    Person::forgetRoles();
    $outcome->go = "/manage/rules/$role" . ($kind === '*' ? '' : "?kind=$kind");
};
