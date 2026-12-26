<?php
namespace Collective;

/**
 * Reads bookmarks.
 *
 *     $file = file_called("<!DOCTYPE NETSCAPE-Bookmark-file-1>\n<H1>Bookmarks</H1>\n<DL><p>\n<DT><H3 PERSONAL_TOOLBAR_FOLDER=\"true\">Bookmarks bar</H3>\n<DL><p>\n<DT><H3>Garden</H3>\n<DL><p>\n<DT><A HREF=\"https://x.example/?a=1&amp;b=2\" ADD_DATE=\"1556704800\" TAGS=\"red,big\">Roses &amp; co</A>\n<DD>All about them\n</DL><p>\n<DT><A HREF=\"https://y.example/\">Y</A>\n<DT><A HREF=\"javascript:alert(1)\">No</A>\n</DL><p>\n</DL>", 'b.html');
 *     [$one, $two] = iterator_to_array(Formats::get('bookmarks')->read($file), false);
 *     [$one['title'], $one['values'], $one['tags'], $one['text'], $one['published']]  →  ['Roses & co', ['web' => 'https://x.example/?a=1&b=2'], ['red', 'big', 'Garden'], 'All about them', 1556704800]
 *     [$two['title'], $two['tags']]  →  ['Y', []]
 */
return function (Archive $files): \Generator {
    $plain = static fn (string $html): string => trim(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    preg_match_all('~<h3\b([^>]*)>(.*?)</h3>|<(/?)dl\b[^>]*>|<a\b([^>]*)>(.*?)</a>|<dd>([^<]*)~is', Table::toUtf8($files->text($files->names()[0], 100_000_000)), $parts, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
    $folders = [];
    $next = '';
    $one = null;
    foreach ($parts as $part) {
        if ($part[2] !== null) { $next = stripos((string) $part[1], 'TOOLBAR_FOLDER') !== false || stripos((string) $part[1], 'UNFILED') !== false ? '' : $plain($part[2]); continue; }
        if ($part[3] !== null) { if ($part[3] === '/') { array_pop($folders); } else { $folders[] = $next; $next = ''; } continue; }
        if ($part[6] !== null) { if ($one) { $one['text'] = $plain($part[6]); } continue; }
        if ($one) { yield $one; }
        $one = null;
        preg_match_all('/([\w-]+)\s*=\s*"([^"]*)"/', (string) $part[4], $facts);
        $facts = array_combine(array_map('strtolower', $facts[1]), array_map(static fn ($value) => html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $facts[2]));
        if (! preg_match('~^https?://~i', $facts['href'] ?? '')) { continue; }
        $one = ['id' => $facts['href'], 'kind' => 'bookmark', 'title' => $plain((string) $part[5]) ?: $facts['href'], 'text' => '', 'format' => 'plain', 'published' => (int) ($facts['add_date'] ?? $facts['time_added'] ?? 0) ?: null, 'tags' => array_values(array_unique(array_filter([...array_map('trim', explode(',', $facts['tags'] ?? '')), ...$folders]))), 'values' => ['web' => $facts['href']]] + (($facts['private'] ?? '') === '1' ? ['audience' => 'me'] : []);
    }
    if ($one) { yield $one; }
};
