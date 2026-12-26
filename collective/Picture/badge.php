<?php
namespace Collective;

/**
 * Draws only the letter of the network in white, on nothing: phones colour it themselves and show it beside the clock.
 *
 *     $image = imagecreatefromstring(Picture::badge('Ivy', 96));
 *     [imagecolorat($image, 48, 48) >> 24, imagecolorat($image, 4, 4) >> 24]  →  [0, 127]
 */
return function (string $name, int $size): string {
    $rows = [];
    foreach (Picture::ink($name, $size, .8) as $row) { $rows[] = implode('', array_map(static fn ($ink) => "\xFF\xFF\xFF" . chr((int) round(255 * $ink)), $row)); }
    return Picture::png($size, $rows);
};
