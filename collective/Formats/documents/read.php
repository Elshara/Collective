<?php
namespace Collective;

/**
 * Reads texts. See the longer example in test/words/Formats/documents/read.php
 */
return function (Archive $files): \Generator {
    $matter = Formats::get('documents')->part('matter');
    $first = static function (array $facts, string ...$names): mixed { foreach ($names as $name) { if (isset($facts[$name]) && $facts[$name] !== '' && $facts[$name] !== []) { return $facts[$name]; } } return null; };
    $word = static fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : (is_array($value) ? trim((string) (is_scalar($found = $value['url'] ?? $value['path'] ?? $value['name'] ?? $value['image'] ?? reset($value)) ? $found : '')) : '');
    $words = static fn (mixed $value): array => is_string($value) ? preg_split('/\s*,\s*/', trim($value), -1, PREG_SPLIT_NO_EMPTY) : array_values(array_filter(array_map($word, (array) $value), static fn ($one) => $one !== ''));
    // Obsidian and others name a file without its folder
    $places = [];
    foreach ($files->names() as $name) { $places[mb_strtolower(basename($name))] ??= $name; $places[mb_strtolower(preg_replace('/\.\w+$/', '', basename($name)))] ??= $name; }
    foreach ($files->names('/\.(md|markdown|mdown|mdx|html?|txt)$/i') as $name) {
        if (preg_match('~(^|/)(\.|__MACOSX/|node_modules/|_site/|_layouts/|_includes/|layouts/|themes/)~', $name)) { continue; }
        $text = Table::toUtf8($files->text($name, 20_000_000));
        $isPage = (bool) preg_match('/\.html?$/i', $name);
        $isPlain = (bool) preg_match('/\.txt$/i', $name);
        $parts = [$text];
        // Several things in one file, as this network writes them
        if (! $isPage && preg_match('/^---\n(?:[a-z]+: [^\n]*\n)*kind: /', $text)) { $parts = preg_split('/\n\n(?=---\n(?:title: "[^\n]*"\n)?kind: "\w+"\nurl: "https?:)/', $text); }
        foreach ($parts as $n => $text) {
            [$facts, $text] = $isPlain ? [[], $text] : $matter($text);
            $file = preg_replace('/\.\w+$/', '', basename($name));
            $date = preg_match('/^(\d{4}-\d\d-\d\d)[-_ ]+(.+)$/', $file, $match) ? $match[1] : '';
            if ($date !== '') { $file = $match[2]; }
            $file = preg_replace('/ [0-9a-f]{32}$/', '', $file); // Notion adds a number to each name
            $one = ['id' => $n || count($parts) > 1 ? (string) ($facts['url'] ?? "$name#$n") : $name, 'kind' => 'article', 'format' => $isPage ? 'html' : ($isPlain ? 'plain' : 'markdown'), 'base' => ltrim(dirname($name), '.')];
            if ($isPage) {
                $entry = Xml::entry(Xml::page($text));
                $one = array_filter($entry) + $one;
                $text = $entry['text'];
            } elseif (! $isPlain) {
                // Paths with spaces, as many programs write them although Markdown does not allow it
                $text = preg_replace('/(!?\[[^\]\n]*\]\()(?!<)([^()<>"\n]*? [^()<>"\n]*\.\w{2,5})\)/', '$1<$2>)', $text);
                $text = preg_replace_callback('/(!?)\[\[([^\]|#\n]*)(#[^\]|\n]*)?(?:\|([^\]\n]*))?\]\]/u', static function ($match) use ($places) {
                    $path = $places[mb_strtolower(basename(trim($match[2])))] ?? null;
                    $title = trim(($match[4] ?? '') !== '' && ! preg_match('/^\d+(x\d+)?$/', $match[4]) ? $match[4] : ($match[1] !== '' ? '' : $match[2]));
                    return $path === null ? $title : "$match[1][$title](</$path>)";
                }, $text);
            }
            $title = $word($first($facts, 'title', 'name'));
            if (! $isPage && ! $isPlain && preg_match('/^\s*#[ \t]+(.+?)[ \t]*#*[ \t]*(?:\n|$)/', $text, $match) && ($title === '' || strcasecmp($title, trim($match[1])) === 0)) { $title = trim($match[1]); $text = substr($text, strlen($match[0])); }
            $kind = $word($first($facts, 'kind', 'type', 'layout'));
            $isKind = Kinds::exists($kind) && $kind !== 'any';
            $isOurs = $isKind && isset($facts['kind']);
            // What this network has added by itself stands after a mark
            if ($isOurs) { $text = preg_split('/\n<!-- (?:contents|comments) -->\n/', $text, 2)[0]; }
            $when = $first($facts, 'date', 'published', 'publishdate', 'published_at', 'pubdate', 'created', 'created_at');
            $isDraft = ($facts['draft'] ?? false) === true || ($facts['published'] ?? null) === false || str_contains("/$name", '/_drafts/');
            $url = $word($first($facts, 'url', 'canonical_url', 'canonicalurl', 'permalink', 'link'));
            $person = $word($first($facts, 'author', 'authors', 'by'));
            // A comment has no page of its own; its number is in the address
            $mark = static fn (string $address): string => preg_match('~#(thing-\d+)$~D', $address, $match) ? $match[1] : $address;
            if (isset($one['id'])) { $one['id'] = $mark($one['id']); }
            $folder = trim(dirname("/$name"), '/');
            $holds = $isOurs ? array_map(static fn ($path) => $places[$path = Formats::get('documents')->place((string) $path, $folder)] ?? $path, array_filter((array) ($facts['holds'] ?? []), 'is_string')) : [];
            $isUntitled = $title === '' && $isOurs && ! (Field::asked($kind)['title'] ?? null)?->required;
            yield array_filter(['title' => $title !== '' ? $title : ($one['title'] ?? ($isUntitled ? null : trim(strtr($file, ['-' => ' ', '_' => ' '])))), 'text' => $text, 'kind' => $isKind ? ($kind === 'person' ? 'profile' : $kind) : null, 'url' => str_starts_with($url, 'http') ? $url : null, 'summary' => $word($first($facts, 'summary', 'excerpt', 'description', 'subtitle', 'abstract')),
                'tags' => array_values(array_unique([...$words($first($facts, 'tags', 'tag', 'keywords')), ...$words($first($facts, 'categories', 'category')), ...$one['tags'] ?? []])), 'published' => is_scalar($when) && ! is_bool($when) ? strtotime((string) $when) ?: null : ($date !== '' ? strtotime("$date UTC") : null),
                'state' => $isDraft ? 'draft' : ($isOurs && in_array($facts['state'] ?? '', ['hidden', 'waiting'], true) ? $facts['state'] : null), 'audience' => $isOurs && is_string($facts['audience'] ?? null) && in_array($facts['audience'], ['members', 'followers', 'friends', 'place', 'people', 'buyers', 'me'], true) ? $facts['audience'] : null,
                'person' => $person === '' ? null : ['title' => $person], 'cover' => $word($first($facts, 'image', 'cover', 'cover_image', 'coverimage', 'featured_image', 'featuredimage', 'thumbnail', 'banner', 'heroimage')), 'language' => $word($first($facts, 'language', 'lang', 'locale')),
                'about' => $isOurs ? $mark(Formats::get('documents')->place($word($facts['about'] ?? ''), $folder)) : null, 'place' => $isOurs && ($space = $word($facts['space'] ?? '')) !== '' ? ['title' => $space] : null, 'holds' => $holds, 'name' => $isOurs && Kinds::get($kind)->named ? $word($facts['name'] ?? '') : null,
                'values' => $isKind ? Formats::get('documents')->values($kind, array_diff_key($facts, array_flip(['kind', 'type', 'layout', 'title', 'name', 'url', 'author', 'date', 'changed', 'tags', 'draft', 'state', 'audience', 'space', 'about', 'holds']))) : null], static fn ($value) => $value !== null && $value !== '' && $value !== []) + $one;
        }
    }
};
