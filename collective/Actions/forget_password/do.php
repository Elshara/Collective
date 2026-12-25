<?php
namespace Collective;

/**
 * Sends a link for a new password. The answer is the same for unknown addresses, so that nobody learns who has an account.
 *
 *     ada();
 *     Action::run('forget_password', null, ['name' => 'ada'])->message === Action::run('forget_password', null, ['name' => 'nobody'])->message  →  true
 *     (int) Db::value('SELECT COUNT(*) FROM {mail_queue} WHERE subject = ?', ['Your new password'])  →  1
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $address = Request::address();
    if (Session::tooMany('new password', $address, 10, 3600)) { throw new Problem(t('There were too many attempts. Please try again later.'), '', 429); }
    Session::recordAttempt('new password', $address);
    $account = Account::find((string) $values['name']);
    if ($account && ! Session::tooMany('new password', $account['screen_name'], 3, 3600)) {
        Session::recordAttempt('new password', $account['screen_name']);
        Account::letter((string) $account['email'], t('Your new password'), [t('Hello {name},', ['name' => $account['full_name'] ?: $account['screen_name']]), t('somebody, probably you, wants a new password for your account. The link works for two hours. If it was not you, you do not have to do anything.')], t('Choose a new password'), Account::key('new password', $account['screen_name'], '/password', 7200), ['priority' => 1]);
    }
    $outcome->message = t('If there is such an account, a letter is on its way to you. Please also look into the folder for spam.');
    $outcome->go = '/sign-in';
};
