<?php
namespace Collective;

/**
 * Makes sure that whoever wants to change something important knows the password.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']);
 *     Account::prove($eve, 'violets and roses')  →  null
 *     Account::prove($eve, 'wrong')  →  throws
 */
return function (Person $person, string $password, string $field = 'password'): void {
    if (Session::tooMany('prove', $person->name, 10, 900)) { throw new Problem(t('There were too many attempts. Please try again in 15 minutes.'), $field, 429); }
    $hash = (string) Db::value('SELECT password FROM {account} WHERE screen_name = ?', [$person->name]);
    if ($hash === '' || ! password_verify(substr($password, 0, Account::LONGEST_PASSWORD), $hash)) { Session::recordAttempt('prove', $person->name); throw new Problem(t('The password is not right.'), $field, 403); }
};
