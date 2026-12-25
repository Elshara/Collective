<?php
namespace Collective;

/**
 * Returns whether this browser has been trusted by the person, so that the code is not needed every time.
 *
 *     Second::known(ada())  →  false
 *     Second::trust(ada());
 *     [Second::known(ada()), Second::known(ben())]  →  [true, false]
 */
return function (Person $person): bool {
    [$until, $signature] = explode('.', (string) ($_COOKIE['known'] ?? '')) + ['', ''];
    return (int) $until > time() && Crypto::verify("$until $person->id " . substr(md5((string) $person->second), 0, 8), 'known browser', $signature);
};
