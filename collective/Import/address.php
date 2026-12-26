<?php
namespace Collective;

/**
 * Finds out what an address in a text means: ['web' => address], ['file' => name in the archive], ['was' => a text in the
 * archive, or an address of the old place], or null if it is to stay as it is. $from: the address of the text itself.
 *
 *     $import = Thing::make('import', [], ada()); $import->archive = archive(['posts/a.md' => '', 'static/img/Red rose.jpg' => 'x']);
 *     $import->address('../static/img/Red%20rose.jpg', 'posts')  →  ['file' => 'static/img/Red rose.jpg']
 *     $import->address('/img/Red rose.jpg?w=5', 'posts')  →  ['file' => 'static/img/Red rose.jpg']
 *     [$import->address('a.md#top', 'posts'), $import->address('//x.example/a'), $import->address('#top'), $import->address('mailto:a@x.example')]  →  [['was' => 'posts/a.md'], ['web' => 'https://x.example/a'], null, null]
 *     $import->address('/about', '', 'https://old.example/2019/roses')  →  ['web' => 'https://old.example/about']
 */
return function (Import $import, string $address, string $base = '', string $from = ''): ?array {
    $address = trim($address);
    if ($address === '' || $address[0] === '#') { return null; }
    if (str_starts_with($address, '//')) { return ['web' => "https:$address"]; }
    if (preg_match('~^([a-z][a-z0-9+.-]+):~i', $address, $match)) { return in_array(strtolower($match[1]), ['http', 'https'], true) ? ['web' => $address] : null; }
    if ($import->places === null) {
        $import->places = [];
        if ($import->archive || ! $import->web) { try { foreach ($import->open()->names() as $name) { $import->places[mb_strtolower(basename($name))][] = $name; } } catch (Problem) { /* the files have been removed */ } }
    }
    $clean = rawurldecode(preg_replace('/[?#].*$/', '', $address));
    $parts = [];
    foreach (explode('/', ($clean !== '' && $clean[0] === '/' ? '' : "$base/") . $clean) as $part) { if ($part === '..') { array_pop($parts); } elseif ($part !== '' && $part !== '.') { $parts[] = $part; } }
    $path = implode('/', $parts);
    $ends = mb_strtolower('/' . ltrim(preg_replace('~^(\.\.?/)+~', '', $clean), '/'));
    $best = null;
    foreach ($import->places[mb_strtolower(basename($path))] ?? [] as $name) {
        if (strcasecmp($name, $path) === 0) { $best = $name; break; }
        // Generators of websites leave out folders such as "static" and "public"
        if ($best === null && str_ends_with(mb_strtolower("/$name"), $ends)) { $best = $name; }
    }
    if ($best !== null) { return [preg_match('/\.(md|markdown|mdown|mdx|html?|txt)$/i', $best) ? 'was' : 'file' => $best]; }
    if ($from === '') { $from = (string) ($import->options['address'] ?? '') ?: (string) $import->web; }
    return $from !== '' ? ['web' => Http::resolve($address, $from)] : ['was' => $path];
};
