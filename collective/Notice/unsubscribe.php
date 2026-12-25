<?php
namespace Collective;

/**
 * Returns the address with which somebody ends e-mails of one sort, without signing in. It works from every mail program.
 *
 *     $address = Notice::unsubscribe(ada(), 'like');
 *     str_contains($address, '/unsubscribe?of=like')  →  true
 *     parse_str(parse_url($address, PHP_URL_QUERY), $query);
 *     Crypto::verify('like ' . ada()->id, 'unsubscribe', $query['key'])  →  true
 */
return function (Person $person, string $type): string {
    return Request::origin() . '/unsubscribe?' . http_build_query(['of' => $type, 'person' => $person->id, 'key' => Crypto::sign("$type $person->id", 'unsubscribe')]);
};
