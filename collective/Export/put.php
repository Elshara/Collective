<?php
namespace Collective;

/**
 * Puts a whole file into the package. "Plain" leaves it uncompressed, as some formats demand it of their first file.
 *
 *     $export = make('export', [], ada()); $export->put('a.txt', str_repeat('Roses. ', 100));
 *     [$export->sizes['count'], $export->sizes['parcel'] < 200]  →  [1, true]
 */
return function (Export $export, string $name, string $text, bool $isPlain = false): void {
    $packed = $isPlain ? $text : gzdeflate($text, 6);
    $method = strlen($packed) < strlen($text) ? 8 : 0;
    if (! $method) { $packed = $text; }
    $export->enter($name, (int) $export->began ?: time(), $method, hexdec(hash('crc32b', $text)), strlen($packed), strlen($text));
    $export->append('parcel', $packed);
};
