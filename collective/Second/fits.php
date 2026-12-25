<?php
namespace Collective;

/**
 * Returns whether a code is right: that of the last, this or the next half minute, or one that has been written down.
 * Each code works once.
 *
 *     $secret = Second::secret(); ada()->second = Secret::seal($secret); ada()->spare = [password_hash('abcd-efgh', PASSWORD_DEFAULT)]; ada()->save();
 *     $code = Second::code($secret, time());
 *     [Second::fits(ada(), $code), Second::fits(ada(), $code)]  →  [true, false]
 *     [Second::fits(ada(), 'ABCD EFGH'), Second::fits(ada(), 'abcd-efgh')]  →  [true, false]
 */
return function (Person $person, string $code): bool {
    $code = strtolower(preg_replace('/[^A-Za-z0-9]/', '', $code));
    if (Session::tooMany('code', $person->name, 8, 900)) { throw new Problem(t('There were too many attempts. Please try again in 15 minutes.'), 'code', 429); }
    $secret = Secret::open((string) $person->second);
    foreach (strlen($code) === 6 && $secret ? [0, -30, 30] : [] as $shift) {
        $step = intdiv(time() + $shift, 30);
        if (hash_equals(Second::code($secret, time() + $shift), $code) && $step > (int) $person->second_used) { $person->second_used = $step; $person->save(); return true; }
    }
    foreach (strlen($code) === 8 ? (array) $person->spare : [] as $n => $hash) {
        if (password_verify(substr($code, 0, 4) . '-' . substr($code, 4), (string) $hash)) { $person->spare = array_values(array_diff_key((array) $person->spare, [$n => 0])); $person->save(); return true; }
    }
    Session::recordAttempt('code', $person->name);
    return false;
};
