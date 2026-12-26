<?php
namespace Collective;

/**
 * Notes a file in the package: writes what stands before it in the archive, and its line in the list at the end. A file
 * that stays where it is ("path") is only noted in the plan: "send the parcel up to here, then this file".
 */
return function (Export $export, string $name, int $time, int $method, int $crc, int $packed, int $size, string $path = ''): void {
    $sizes = (array) $export->sizes;
    $start = ($sizes['parcel'] ?? 0) + ($sizes['outside'] ?? 0);
    $export->append('parcel', Archive::head($name, $time, $method, $crc, $packed, $size));
    $export->append('list', Archive::listed($name, $time, $method, $crc, $packed, $size, $start));
    $sizes = (array) $export->sizes;
    $sizes['count'] = ($sizes['count'] ?? 0) + 1;
    if ($path !== '') { $export->sizes = $sizes; $export->append('plan', $sizes['parcel'] . " $size $path\n"); $sizes = (array) $export->sizes; $sizes['outside'] = ($sizes['outside'] ?? 0) + $size; }
    $export->sizes = $sizes;
};
