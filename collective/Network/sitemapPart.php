<?php
namespace Collective;

/**
 * Lists the things of a kind whose numbers lie in the same 5000, with their pictures and videos; articles of the last two
 * days as news.
 *
 *     $photo = make('photo', ['title' => 'Roses', 'image' => ['url' => '/files/a/b.png', 'type' => 'image/png']]);
 *     $xml = Network::sitemapPart('photo', 0);
 *     [str_contains($xml, '<loc>' . $photo->url(true) . '</loc>'), str_contains($xml, '<image:loc>https://network.example/files/a/b.png</image:loc>')]  →  [true, true]
 *     make('article', ['title' => 'Slugs & snails']);
 *     str_contains(Network::sitemapPart('article', 0), '<news:title>Slugs &amp; snails</news:title>')  →  true
 */
return function (string $kind, int $part): string {
    $origin = Request::origin();
    $x = Format::named('xml');
    $full = static fn (string $url) => str_starts_with($url, '/') ? $origin . $url : $url;
    $rows = Db::all('SELECT * FROM {thing} WHERE kind = ? AND id >= ? AND id < ? AND state = \'public\' AND audience = \'everyone\' AND origin = \'\' AND parent = 0 AND published <= ? ORDER BY id', [$kind, $part * 5000, ($part + 1) * 5000, time()]);
    $xml = '';
    foreach ($rows as $row) {
        $thing = Thing::from($row);
        if (! Thing::isFindable($thing)) { continue; }
        $more = '';
        if ($thing->word()->is('video')) {
            $file = Thing::files($thing)[0] ?? null;
            $embed = is_string($thing->embed) ? Embed::fromUrl($thing->embed) : null;
            $picture = $thing->picture !== '' ? $full($thing->picture) : ($embed && $embed->picture ? $embed->picture : '');
            if ($picture !== '' && ($file || $embed)) {
                $more = $x('video:video', [$x('video:thumbnail_loc', $picture), $x('video:title', $thing->headline(100)), $x('video:description', Text::excerpt($thing->text, 2000) ?: $thing->headline(100)), $file ? $x('video:content_loc', $file['url']) : $x('video:player_loc', $embed->source), ! empty($file['duration']) ? $x('video:duration', (string) max(1, min(28800, (int) $file['duration']))) : '', $x('video:publication_date', Time::iso($thing->published))]);
            }
        } elseif ($thing->picture !== '') { $more = $x('image:image', [$x('image:loc', $full($thing->picture))]); }
        if ($thing->word()->is('article') && $thing->published > time() - 2 * 86400) { $more .= $x('news:news', [$x('news:publication', [$x('news:name', (string) Setting::get('name')), $x('news:language', strtok($thing->language ?: Text::language(), '-'))]), $x('news:publication_date', Time::iso($thing->published)), $x('news:title', $thing->headline(150))]); }
        $xml .= $x('url', [$x('loc', $thing->url(true)), $x('lastmod', Time::iso(max($thing->changed, $thing->published))), $more]) . "\n";
    }
    return '<?xml version="1.0" encoding="UTF-8"?>' . "\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:image=\"http://www.google.com/schemas/sitemap-image/1.1\" xmlns:video=\"http://www.google.com/schemas/sitemap-video/1.1\" xmlns:news=\"http://www.google.com/schemas/sitemap-news/0.9\">\n$xml</urlset>\n";
};
