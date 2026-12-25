<?php
namespace Collective;

/**
 * Returns to whom a key belongs, as made by Account::key(), or null. With $isUsed it does not work a second time.
 */
return function (string $purpose, string $key, bool $isUsed = false): ?array {
    $address = Request::address();
    if (Session::tooMany('key', $address, 30, 3600)) { throw new Problem(t('There were too many attempts. Please try again later.'), '', 429); }
    $found = Tokens::find($purpose, $key);
    if (! $found) { Session::recordAttempt('key', $address); return null; }
    if ($isUsed) { Tokens::delete($key); }
    return $found;
};
