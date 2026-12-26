<?php
namespace Collective;

/**
 * Draws the sign of a network that has no picture yet: the first letter of its name on its colour, or a flower if the
 * letter is not known. "whole" fills the square to its corners, for phones that cut it to a shape of their own.
 *
 *     $size = fn ($png) => array_slice(getimagesizefromstring($png), 0, 2);
 *     [$size(Picture::mark('Garden', 192, '#1d6b52')), $size(Picture::mark('花', 32, '#fff', true))]  →  [[192, 192], [32, 32]]
 *     $image = imagecreatefromstring(Picture::mark('I', 64, '#ff0000'));
 *     [imagecolorat($image, 32, 32) & 0xffffff, imagecolorat($image, 14, 32) & 0xffffff, imagecolorat($image, 0, 0) >> 24]  →  [0xffffff, 0xff0000, 127]
 */
return function (string $name, int $size, string $colour, bool $isWhole = false): string {
    $ground = array_map('hexdec', str_split(strlen($colour) === 4 ? preg_replace('/#(.)(.)(.)/', '$1$1$2$2$3$3', $colour) : ltrim($colour, '#'), 2));
    $light = Look::contrast($colour, '#ffffff') >= 3 ? 255 : 17;
    $round = $size * .22;
    $flat = $size / 2 - $round;
    $rows = [];
    foreach (Picture::ink($name, $size, $isWhole ? .52 : .64) as $y => $row) {
        $down = max(0, abs($y + .5 - $size / 2) - $flat);
        $line = '';
        foreach ($row as $x => $ink) {
            foreach ($ground as $one) { $line .= chr((int) round($one + ($light - $one) * $ink)); }
            $line .= $isWhole ? "\xFF" : chr((int) round(255 * max(0, min(1, .5 + $round - hypot(max(0, abs($x + .5 - $size / 2) - $flat), $down)))));
        }
        $rows[] = $line;
    }
    return Picture::png($size, $rows);
};
