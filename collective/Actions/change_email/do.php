<?php
namespace Collective;

/**
 * Sends a link to the new address; the old one is told as well.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']);
 *     Action::run('change_email', null, ['email' => 'neweve@example.com', 'password' => 'violets and roses'], $eve)->isGood()  →  true
 *     (int) Db::value('SELECT COUNT(*) FROM {mail_queue}')  →  2
 *     $eve->account()['email']  →  'eve@example.com'
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    Account::prove($person, (string) $values['password']);
    $old = (string) ($person->account()['email'] ?? '');
    $email = mb_strtolower((string) $values['email']);
    $hello = t('Hello {name},', ['name' => $person->title]);
    // Nobody learns here whether an address has an account; its owner does
    if (Account::find($email)) { Account::letter($email, t('Your address'), [$hello, t('somebody wants to use this address for another account. It belongs to yours, so nothing has changed.')]); }
    else { Account::letter($email, t('Please confirm your address'), [$hello, t('please confirm that this is your address.')], t('Confirm the address'), Account::key('confirm address', $person->name, '/settings/account', 86400, $email)); }
    if ($old !== '') { Account::letter($old, t('Your address is being changed'), [$hello, t('somebody, probably you, is changing the address of your account. If it was not you, please change your password at once.')], t('My account'), Request::origin() . '/settings/account'); }
    $outcome->go = '/settings/account';
};
