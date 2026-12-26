<?php
namespace Collective;

/**
 * Returns the files that a value names, each with the address where it is and what is known about it: from one address,
 * several of them, a file, or a list of files.
 *
 *     Import::sources('https://a.example/1.png, https://a.example/2.png')  →  [['source' => 'https://a.example/1.png'], ['source' => 'https://a.example/2.png']]
 *     Import::sources(['url' => 'files/a.png', 'alt' => 'A', 'id' => 5])  →  [['source' => 'files/a.png', 'alt' => 'A']]
 *     Import::sources([['url' => 'a.png'], 'b.png'])  →  [['source' => 'a.png'], ['source' => 'b.png']]
 */
return static function (mixed $value): array {
    $list = is_array($value) ? (isset($value['url']) || isset($value['source']) || isset($value['part']) ? [$value] : array_values($value)) : preg_split('/[\s,]+(?=https?:)/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_filter(array_map(static fn ($one) => is_array($one)
        ? array_filter(['source' => is_scalar($one['source'] ?? $one['url'] ?? '') ? (string) ($one['source'] ?? $one['url'] ?? '') : ''] + array_intersect_key($one, ['name' => 0, 'alt' => 0, 'part' => 0, 'type' => 0, 'poster' => 0, 'duration' => 0, 'width' => 0, 'height' => 0]), static fn ($fact) => is_scalar($fact) && $fact !== '')
        : (is_scalar($one) && (string) $one !== '' ? ['source' => (string) $one] : []), $list)));
};
