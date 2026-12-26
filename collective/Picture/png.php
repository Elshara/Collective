<?php
namespace Collective;

/**
 * Makes a PNG file of rows of pixels, each with four bytes: red, green, blue and how much covers what is behind it.
 *
 *     getimagesizefromstring(Picture::png(2, ["\1\2\3\xFF\1\2\3\xFF", "\1\2\3\0\1\2\3\0"]))['mime']  →  'image/png'
 */
return function (int $width, array $rows): string {
    $part = static fn (string $name, string $data) => pack('N', strlen($data)) . $name . $data . pack('N', crc32($name . $data));
    return "\x89PNG\r\n\x1A\n" . $part('IHDR', pack('NNCCCCC', $width, count($rows), 8, 6, 0, 0, 0)) . $part('IDAT', gzcompress("\0" . implode("\0", $rows), 9)) . $part('IEND', '');
};
