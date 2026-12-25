<?php
namespace Collective;

/**
 * Returns the files in the value of a field, whether it holds one or several.
 *
 *     File::list(['url' => '/files/a.png'])  →  [['url' => '/files/a.png']]
 *     File::list([['url' => '/files/a.png'], ['url' => '/files/b.png']])  →  [['url' => '/files/a.png'], ['url' => '/files/b.png']]
 *     File::list(null)  →  []
 */
return function (mixed $value): array {
    if (is_string($value) && $value !== '') { return [['url' => $value, 'name' => basename((string) parse_url($value, PHP_URL_PATH)), 'type' => Files::TYPES[strtolower(pathinfo((string) parse_url($value, PHP_URL_PATH), PATHINFO_EXTENSION))] ?? 'image/jpeg']]; }
    if (! is_array($value)) { return []; }
    return isset($value['url']) ? [$value] : array_values(array_filter($value, static fn ($file) => is_array($file) && isset($file['url'])));
};
