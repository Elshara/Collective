<?php
namespace Collective;

/**
 * Returns the pair of keys by which push services recognise this network. It is made once; the private one is kept sealed.
 *
 *     $keys = Push::keys();
 *     [strlen(Key::point($keys['public'])), Push::keys() === $keys]  →  [65, true]
 */
return function (): array {
    $kept = \Collective_Settings::get('push.keys');
    $keys = $kept ? json_decode((string) Crypto::open($kept, Config::key('push')), true) : null;
    if (! $keys) { $keys = Key::pair('ec'); \Collective_Settings::set('push.keys', Crypto::seal((string) json_encode($keys), Config::key('push'))); }
    return $keys;
};
