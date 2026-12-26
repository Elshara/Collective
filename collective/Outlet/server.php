<?php
namespace Collective;

/**
 * Finds the name of a server in what people type when they are asked for it: an address, an account, or the name itself.
 *
 *     array_map(fn ($text) => Outlet::server($text), ['mastodon.social', ' https://Garden.Social/@ada ', '@ada@garden.social', 'ada@garden.social', 'my server', 'localhost'])  →  ['mastodon.social', 'garden.social', 'garden.social', 'garden.social', '', '']
 */
return function (string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace(['@^https?://@', '@[/?#].*$@s', '/^.*\@/s'], '', preg_replace('@^(https?://[^/]+)/.*$@s', '$1', $text));
    return preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}(?::\d{2,5})?$/D', $text) ? $text : '';
};
