<?php
namespace Collective;

/**
 * Reads what View::sealed() has written, or returns null if it has been changed or belongs to somebody else.
 */
return function (string $sealed, ?Person $person = null): ?array {
    [$text, $signature] = explode('.', $sealed, 2) + ['', ''];
    if (! Crypto::verify($text, 'view ' . ($person ?? Person::current())->id, $signature)) { return null; }
    return json_decode(Crypto::decode($text), true);
};
