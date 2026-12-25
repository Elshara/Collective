<?php
namespace Collective;

/**
 * Makes an account and the person who belongs to it. Gives: email, password, title (how the person is called), and any
 * other values of the person.
 *
 *     $eve = Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Eve Müller', 'city' => 'Rome']);
 *     [$eve->name, $eve->title, $eve->city]  →  ['evemuller', 'Eve Müller', 'Rome']
 *     Account::make(['email' => 'eve@example.com', 'password' => 'violets and roses', 'title' => 'Another'])  →  throws
 *     Account::make(['email' => 'no address', 'password' => 'violets and roses', 'title' => 'Another'])  →  throws
 */
return function (array $values): Person {
    $email = mb_strtolower(trim((string) ($values['email'] ?? '')));
    if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) { throw new Problem(t('This is not an e-mail address.'), 'email'); }
    Account::check((string) ($values['password'] ?? ''), $email);
    $title = Input::clean((string) ($values['title'] ?? ''));
    if ($title === '') { throw new Problem(t('Please say how you are called.'), 'title'); }
    if (Account::find($email)) { throw new Problem(t('There is an account with this address already. Do you want to sign in?'), 'email', 409); }
    $name = Account::name((string) ($values['name'] ?? '') ?: $title);
    $now = time();
    Db::insert('account', ['screen_name' => $name, 'email' => $email, 'password' => password_hash(substr($values['password'], 0, Account::LONGEST_PASSWORD), PASSWORD_DEFAULT), 'full_name' => $title, 'created' => $now, 'updated' => $now, 'last_seen' => $now]);
    $person = Thing::make('person', ['name' => $name, 'title' => $title, 'published' => $now], Person::guest())->set(array_diff_key($values, array_flip(['email', 'password', 'title', 'name'])));
    $person->state = (string) ($values['state'] ?? 'public');
    return $person->save();
};
