<?php
namespace Collective;

/**
 * Signs somebody in with a name and a password.
 *
 *     Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']);
 *     Action::run('sign_in', null, ['name' => 'eve', 'password' => 'wrong'])->problems  →  ['password' => 'The name or the password is not right.']
 *     $outcome = Action::run('sign_in', null, ['name' => 'eve', 'password' => 'violets and roses', 'go' => '/photos']);
 *     [$outcome->isGood(), $outcome->go]  →  [true, '/photos']
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $account = Account::open((string) $values['name'], (string) $values['password']);
    Account::enter($account, $outcome, (string) ($values['go'] ?? ''), (string) ($values['begun'] ?? ''));
};
