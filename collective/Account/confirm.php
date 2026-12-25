<?php
namespace Collective;

/**
 * Notes that an e-mail address belongs to a person, and uses it from now on.
 *
 *     Account::confirm(ada(), 'new@example.com');
 *     [ada()->account()['email'], (int) ada()->account()['verified']]  →  ['new@example.com', 1]
 */
return function (Person $person, string $email): void {
    $email = mb_strtolower(trim($email));
    if ($email === '' || Db::value('SELECT id FROM {account} WHERE email = ? AND screen_name <> ?', [$email, $person->name])) { throw new Problem(t('This address belongs to another account.'), 'email', 409); }
    Db::update('account', ['email' => $email, 'verified' => 1, 'updated' => time()], ['screen_name' => $person->name]);
};
