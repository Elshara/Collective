<?php
namespace Collective;

/**
 * Lists the parts of the sitemap.
 *
 *     make('photo', ['title' => 'Roses']); make('photo', ['title' => 'Mine', 'audience' => 'me']);
 *     $xml = simplexml_load_string(Network::sitemap());
 *     array_values(array_filter(array_map('strval', iterator_to_array($xml->sitemap, false) ? [$xml->sitemap[0]->loc, $xml->xpath('//*[contains(text(), "photo")]')[0]] : [])))  →  ['https://network.example/sitemap.xml?kind=ways', 'https://network.example/sitemap.xml?kind=photo&part=0']
 */
return function (): string {
    $origin = Request::origin();
    $x = Format::named('xml');
    $kinds = Network::findable();
    $xml = $x('sitemap', [$x('loc', "$origin/sitemap.xml?kind=ways")]) . "\n";
    $rows = Db::all('SELECT kind, (id - id % 5000) AS start, MAX(changed) AS changed, MAX(published) AS published FROM {thing} WHERE kind IN (' . Db::marks($kinds) . ') AND state = \'public\' AND audience = \'everyone\' AND origin = \'\' AND parent = 0 AND published <= ? GROUP BY kind, (id - id % 5000) ORDER BY kind, start', [...$kinds, time()]);
    foreach ($rows as $row) { $xml .= $x('sitemap', [$x('loc', "$origin/sitemap.xml?kind=$row[kind]&part=" . intdiv((int) $row['start'], 5000)), $x('lastmod', Time::iso(max((int) $row['changed'], (int) $row['published'])))]) . "\n"; }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n$xml</sitemapindex>\n";
};
