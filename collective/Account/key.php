<?php
namespace Collective;

/**
 * Makes an address with a key that is sent by mail: for a new password, for confirming an e-mail address. It works once
 * and for a limited time.
 *
 *     ada();
 *     $address = Account::key('new password', 'ada', '/password', 3600);
 *     str_starts_with($address, Request::origin() . '/password?key=')  →  true
 *     parse_str(parse_url($address, PHP_URL_QUERY), $query);
 *     Account::opened('new password', $query['key'])['subject']  →  'ada'
 *     Account::opened('new password', $query['key'], true) !== null  →  true
 *     Account::opened('new password', $query['key'])  →  null
 */
return function (string $purpose, string $name, string $path, int $seconds, string $data = ''): string {
    return Request::origin() . $path . (str_contains($path, '?') ? '&' : '?') . 'key=' . Tokens::create($purpose, $name, $seconds, $data);
};
