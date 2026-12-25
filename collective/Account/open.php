<?php
namespace Collective;

/**
 * Checks a password, and returns the account. Whoever tries many has to wait.
 *
 *     Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve']);
 *     Account::open('eve@example.com', 'violets and roses')['screen_name']  →  'eve'
 *     Account::open('eve', 'wrong')  →  throws
 *     Account::open('nobody', 'wrong')  →  throws
 */
return function (string $name, string $password): array {
    $address = Request::address();
    if (Session::tooMany('sign-in', $name, 10, 900) || Session::tooMany('sign-in', $address, 50, 900)) { throw new Problem(t('There were too many attempts. Please try again in 15 minutes.'), 'password', 429); }
    $password = substr($password, 0, Account::LONGEST_PASSWORD);
    $account = Account::find($name);
    // Take as long for an unknown account as for a wrong password, so that nobody can find out who has one
    $isRight = $account ? password_verify($password, (string) $account['password']) : password_hash($password, PASSWORD_DEFAULT) === '';
    if (! $isRight) {
        Session::recordAttempt('sign-in', $name);
        Session::recordAttempt('sign-in', $address);
        throw new Problem(t('The name or the password is not right.'), 'password', 401);
    }
    Session::clearAttempts('sign-in', $name);
    if (password_needs_rehash($account['password'], PASSWORD_DEFAULT)) { Db::update('account', ['password' => password_hash($password, PASSWORD_DEFAULT)], ['id' => $account['id']]); }
    return $account;
};
