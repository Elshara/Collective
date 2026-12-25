<?php
namespace Collective;

/**
 * Changes the password of somebody who has a key from a letter. All other browsers are signed out.
 *
 *     ada(); parse_str(parse_url(Account::key('new password', 'ada', '/password', 60), PHP_URL_QUERY), $query);
 *     Action::run('new_password', null, ['key' => $query['key'], 'password' => 'tulips and snow'])->isGood()  →  true
 *     Account::open('ada', 'tulips and snow')['screen_name']  →  'ada'
 *     Action::run('new_password', null, ['key' => $query['key'], 'password' => 'another one'])->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $found = Account::opened('new password', (string) ($values['key'] ?? '')) ?? throw new Problem(t('This link does not work any more. Please ask for a new one.'), '', 410);
    $account = Account::find($found['subject']);
    Account::check((string) $values['password'], (string) $account['email']);
    Tokens::delete((string) $values['key']);
    Db::update('account', ['password' => password_hash(substr($values['password'], 0, Account::LONGEST_PASSWORD), PASSWORD_DEFAULT), 'verified' => 1, 'updated' => time()], ['id' => $account['id']]);
    Session::endOthers($account['screen_name']);
    Account::letter((string) $account['email'], t('Your password has been changed'), [t('Your password for {network} has just been changed. If it was not you, please ask for a new one at once.', ['network' => (string) Setting::get('name')])], t('Ask for a new password'), Request::origin() . '/password');
    Account::enter($account, $outcome);
};
