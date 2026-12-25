<?php
namespace Collective;

/**
 * Changes the password of somebody who knows the old one, and signs out all other browsers.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']);
 *     Action::run('change_password', null, ['old' => 'wrong', 'password' => 'tulips and snow'], $eve)->problems  →  ['old' => 'The password is not right.']
 *     Action::run('change_password', null, ['old' => 'violets and roses', 'password' => 'tulips and snow'], $eve)->isGood()  →  true
 *     Account::open('eve', 'tulips and snow')['screen_name']  →  'eve'
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    Account::prove($person, (string) $values['old'], 'old');
    Account::check((string) $values['password'], (string) ($person->account()['email'] ?? ''));
    Db::update('account', ['password' => password_hash(substr($values['password'], 0, Account::LONGEST_PASSWORD), PASSWORD_DEFAULT), 'updated' => time()], ['screen_name' => $person->name]);
    Session::endOthers($person->name);
    Account::letter((string) ($person->account()['email'] ?? ''), t('Your password has been changed'), [t('Your password for {network} has just been changed. If it was not you, please ask for a new one at once.', ['network' => (string) Setting::get('name')])], t('Ask for a new password'), Request::origin() . '/password');
    $outcome->go = '/settings/account';
};
