<?php
namespace Collective;

/**
 * Returns an address of this network without its beginning, so that it stays right when the network moves. Its earlier
 * addresses count as well. All others stay as they are.
 *
 *     Text::own('https://network.example/photos?page=2#top')  →  '/photos?page=2#top'
 *     Text::own('HTTPS://NETWORK.example')  →  '/'
 *     Text::own('https://network.example.org/photos')  →  'https://network.example.org/photos'
 *     [Text::own('/photos'), Text::own('https://network.example//evil.example')]  →  ['/photos', '/evil.example']
 *     Config::override(['earlier' => ['http://old.example:8080']]);
 *     [Text::own('http://old.example:8080/photos'), Text::own('http://old.example/photos')]  →  ['/photos', 'http://old.example/photos']
 *     Config::override(['earlier' => null]);
 */
return function (string $address): string {
    if (strncasecmp($address, 'http', 4) !== 0) { return $address; }
    foreach ([Request::origin(), ...array_filter((array) Config::get('earlier', []))] as $origin) {
        if (strncasecmp($address, $origin, strlen($origin)) === 0 && preg_match('@^(?:[/?#].*)?$@Ds', $rest = substr($address, strlen($origin)))) { return ($rest[0] ?? '') === '/' ? '/' . ltrim($rest, '/') : "/$rest"; }
    }
    return $address;
};
