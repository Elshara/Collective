<?php
namespace Collective;

/**
 * Switches the second step on, after the first code has proved that the app works, and shows spare codes.
 *
 *     $secret = Second::secret();
 *     Action::run('begin_second', null, ['secret' => Secret::seal($secret), 'code' => '000000'], ada())->isGood()  →  false
 *     $outcome = Action::run('begin_second', null, ['secret' => Secret::seal($secret), 'code' => Second::code($secret, time())], ada());
 *     [$outcome->isGood(), count(ada()->spare), Secret::open(ada()->second) === $secret]  →  [true, 8, true]
 */
return function (mixed $nothing, array $values, Person $person, Outcome $outcome): void {
    $secret = Secret::open((string) ($values['secret'] ?? ''));
    if (! $secret) { throw new Problem(t('This form does not work any more. Please open the page again.')); }
    $code = preg_replace('/\D/', '', (string) $values['code']);
    if (! array_filter([0, -30, 30], static fn ($shift) => hash_equals(Second::code($secret, time() + $shift), $code))) { throw new Problem(t('This code is not right. Please also check the clock of your phone.'), 'code'); }
    $spare = [];
    for ($n = 0; $n < 8; $n++) { $spare[] = substr(strtolower(Second::secret()), 0, 4) . '-' . substr(strtolower(Second::secret()), 0, 4); }
    $person->second = Secret::seal($secret);
    $person->spare = array_map(static fn ($one) => password_hash($one, PASSWORD_BCRYPT, ['cost' => 8]), $spare);
    $person->save();
    Session::endOthers($person->name);
    Account::letter((string) ($person->account()['email'] ?? ''), t('The second step is switched on'), [t('From now on, whoever signs in to your account needs a code from your phone.')]);
    $outcome->message = t('Switched on. Write down these codes and keep them safe. Each of them works once if you do not have your phone: {codes}', ['codes' => implode('  ', $spare)]);
    $outcome->go = '/settings/account';
};
