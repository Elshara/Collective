<?php
namespace Collective;

/**
 * Finds the mail server of the address, sends a letter to whoever does this, and keeps the settings if that has worked.
 *
 *     Action::run('set_mail', null, ['way' => 'account', 'from' => 'hello@garden.example'], olivia())->problems  →  ['secret' => 'This is needed.']
 *     Action::run('set_mail', null, ['way' => 'server'], cora())->isGood()  →  false
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $before = (array) Config::get('mail', []);
    $mail = ['transport' => 'mail', 'per_hour' => (int) ($values['per_hour'] ?? 200)];
    if ($values['way'] === 'account') {
        $password = (string) ($values['secret'] ?? '');
        if ($password === '' && ($before['from'] ?? '') === $values['from']) { $password = (string) ($before['password'] ?? ''); }
        if ($password === '') { throw new Problem(t('This is needed.'), 'secret'); }
        $mail = Mail::find(['from' => $values['from'], 'password' => $password, 'host' => trim((string) ($values['host'] ?? '')), 'port' => $values['port'] ?? null, 'secure' => $values['secure'] ?? null, 'user' => $values['user'] ?? '']) + ['transport' => 'smtp', 'from' => $values['from']] + $mail;
    }
    Config::save(['mail' => $mail]);
    $email = (string) ($person->account()['email'] ?? '');
    $problem = \Collective_Mailer::sendNow($email, t('It works'), t('This is a test from {network}. If you can read it, e-mail works.', ['network' => (string) Setting::get('name')]));
    if ($problem !== null) {
        Config::save(['mail' => $before]);
        throw new Problem(t('It could not be sent: {reason}', ['reason' => $problem]), $values['way'] === 'account' ? 'from' : 'way');
    }
    \Collective_Settings::set('mail.tested', time());
    Checkup::note('mail');
    $outcome->message = t('A letter is on its way to {address}. If it does not arrive, please also look among the unwanted e-mails.', ['address' => $email]);
    $outcome->go = '/manage/system';
};
