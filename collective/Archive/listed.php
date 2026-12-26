<?php
namespace Collective;

/** Returns the line for a file in the list at the end of a ZIP archive. "Start" is where its head stands. */
return static function (string $name, int $time, int $method, int $crc, int $packed, int $size, int $start, bool $isLater = false): string {
    $large = '';
    foreach ([$size, $packed, $start] as $number) { if ($number >= 0xFFFFFFFF) { $large .= pack('P', $number); } }
    $extra = $large === '' ? '' : pack('vv', 1, strlen($large)) . $large;
    return pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 0x031E, $extra === '' ? 20 : 45, $isLater ? 0x0808 : 0x0800, $method, ...Archive::stamp($time), ...[$crc, min($packed, 0xFFFFFFFF), min($size, 0xFFFFFFFF), strlen($name), strlen($extra), 0, 0, 0, 0100644 << 16, min($start, 0xFFFFFFFF)]) . $name . $extra;
};
