<?php
namespace Collective;

/**
 * Returns where a path leads that is written in a text: the name of another file, seen from the folder of the text.
 *
 *     $place = Formats::get('documents')->part('place');
 *     [$place('../photos/red.md', 'albums'), $place('b%20c.md', ''), $place('https://x.example/a', 'albums')]  →  ['photos/red.md', 'b c.md', 'https://x.example/a']
 */
return static function (string $path, string $folder): string {
    if (preg_match('~^https?://~i', $path)) { return $path; }
    $parts = [];
    foreach (explode('/', trim("$folder/", '/') . '/' . rawurldecode(trim($path))) as $part) { if ($part === '..') { array_pop($parts); } elseif ($part !== '' && $part !== '.') { $parts[] = $part; } }
    return implode('/', $parts);
};
