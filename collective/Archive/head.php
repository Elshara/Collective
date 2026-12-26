<?php
namespace Collective;

/**
 * Returns what stands before a file in a ZIP archive. Method 8 is packed with deflate, 0 is not packed. Sizes that are only
 * known afterwards are 0 here, and are written behind the file (Archive/pack.php).
 *
 *     strlen(Archive::head('a.txt', 0, 0, 5, 3, 3))  →  35
 */
return static function (string $name, int $time, int $method, int $crc, int $packed, int $size, bool $isLater = false): string {
    $isLarge = $packed >= 0xFFFFFFFF || $size >= 0xFFFFFFFF;
    $extra = $isLarge ? pack('vvPP', 1, 16, $size, $packed) : '';
    return pack('VvvvvvVVVvv', 0x04034b50, $isLarge ? 45 : 20, $isLater ? 0x0808 : 0x0800, $method, ...Archive::stamp($time), ...[$crc, $isLarge ? 0xFFFFFFFF : $packed, $isLarge ? 0xFFFFFFFF : $size, strlen($name), strlen($extra)]) . $name . $extra;
};
