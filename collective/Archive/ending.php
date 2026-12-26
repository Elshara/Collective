<?php
namespace Collective;

/** Returns what stands at the very end of a ZIP archive: how many files it has, how long the list is, and where it begins. */
return static function (int $count, int $size, int $at): string {
    $large = $count >= 0xFFFF || $at >= 0xFFFFFFFF ? pack('VPvvVVPPPP', 0x06064b50, 44, 45, 45, 0, 0, $count, $count, $size, $at) . pack('VVPV', 0x07064b50, 0, $at + $size, 1) : '';
    return $large . pack('VvvvvVVv', 0x06054b50, 0, 0, min($count, 0xFFFF), min($count, 0xFFFF), $size, min($at, 0xFFFFFFFF), 0);
};
