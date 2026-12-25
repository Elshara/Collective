<?php
namespace Collective;

/**
 * Remembers this browser for 60 days, so that the person does not need a code there.
 */
return function (Person $person): void {
    $until = time() + 60 * 86400;
    $_COOKIE['known'] = "$until." . Crypto::sign("$until $person->id " . substr(md5((string) $person->second), 0, 8), 'known browser');
    if (! headers_sent()) { setcookie('known', $_COOKIE['known'], ['expires' => $until, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => Request::isSecure()]); }
};
