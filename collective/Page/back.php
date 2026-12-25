<?php
namespace Collective;

/**
 * Returns an address within the network to which somebody can be sent, or the default if it leads somewhere else.
 *
 *     Page::back('/photos?page=2')  →  '/photos?page=2'
 *     Page::back('https://evil.example/', '/photos')  →  '/photos'
 *     Page::back('//evil.example/')  →  '/'
 *     Page::back('/\evil.example')  →  '/'
 */
return function (?string $address, string $default = '/'): string {
    $address = (string) $address;
    $origin = Request::origin();
    if (str_starts_with($address, "$origin/")) { $address = substr($address, strlen($origin)); }
    return preg_match('@^/(?![/\\\\])[^\x00-\x1f\\\\]*$@D', $address) ? $address : $default;
};
