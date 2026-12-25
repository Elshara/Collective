<?php
namespace Collective;

/**
 * Returns who has invited, and to which space, or null if the link is wrong or too old.
 *
 *     Invitation::read('1-2-3-wrong')  →  null
 *     Invitation::read(substr(strrchr(Invitation::make(ada(), null, -5), '/'), 1))  →  null
 */
return function (string $text): ?array {
    if (! preg_match('/^(([0-9a-z]+)-([0-9a-z]+)-([0-9a-z]+))-([\w-]{22})$/D', $text, $match) || ! hash_equals(substr(Crypto::sign($match[1], 'invitation'), 0, 22), $match[5])) { return null; }
    if ((int) base_convert($match[4], 36, 10) < time()) { return null; }
    $person = Thing::get((int) base_convert($match[2], 36, 10));
    return $person instanceof Person && $person->state === 'public' ? ['person' => $person->id, 'place' => (int) base_convert($match[3], 36, 10)] : null;
};
