<?php
namespace Collective;

/**
 * Writes the size of a file for people.
 *
 *     [File::size(900), File::size(1536), File::size(5 * 1048576)]  →  ['900 bytes', '1.5 KB', '5 MB']
 */
return function (int $bytes): string {
    foreach (['GB' => 1073741824, 'MB' => 1048576, 'KB' => 1024] as $unit => $size) { if ($bytes >= $size) { return Text::number(round($bytes / $size, $bytes < 10 * $size ? 1 : 0)) . ' ' . $unit; } }
    return Text::count($bytes, 'One byte', '{n} bytes');
};
