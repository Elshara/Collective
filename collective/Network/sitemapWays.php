<?php
namespace Collective;

/**
 * Lists the pages that lead to the things: the main page and the lists.
 *
 *     str_contains(Network::sitemapWays(), '<loc>https://network.example/photos</loc>')  →  true
 */
return function (): string {
    $origin = Request::origin();
    $x = Format::named('xml');
    $xml = '';
    foreach (['/', '/discover', '/connect', ...array_map(static fn ($kind) => '/' . Kinds::get($kind)->address, Network::findable())] as $path) { $xml .= $x('url', [$x('loc', $origin . $path)]) . "\n"; }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n$xml</urlset>\n";
};
