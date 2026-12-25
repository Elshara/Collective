<?php
namespace Collective;

/**
 * Switches the second step off.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve', 'second' => Secret::seal('X')]);
 *     Action::run('end_second', null, ['password' => 'wrong'], $eve)->isGood()  →  false
 *     Action::run('end_second', null, ['password' => 'violets and roses'], $eve)->isGood()  →  true
 *     $eve->second  →  null
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    Account::prove($person, (string) $values['password']);
    $person->second = $person->spare = $person->second_used = null;
    $person->save();
    Account::letter((string) ($person->account()['email'] ?? ''), t('The second step is switched off'), [t('From now on, the password is enough to sign in to your account. If it was not you, please change your password at once.')], t('My account'), Request::origin() . '/settings/account');
    $outcome->go = '/settings/account';
};
