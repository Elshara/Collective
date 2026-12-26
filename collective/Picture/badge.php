<?php
namespace Collective;

/**
 * Draws only the letter of the network in white, on nothing: phones colour it themselves and show it beside the clock.
 *
 *     $image = imagecreatefromstring(Picture::badge('Ivy', 96));
 *     [imagecolorat($image, 48, 48) >> 24, imagecolorat($image, 4, 4) >> 24]  →  [0, 127]
 */
return function (string $name, int $size): string {
    $image = imagecreatefromstring(Picture::mark($name, $size, '#000000', true));
    $badge = imagecreatetruecolor($size, $size);
    imagealphablending($badge, false);
    imagesavealpha($badge, true);
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) { imagesetpixel($badge, $x, $y, imagecolorallocatealpha($badge, 255, 255, 255, 127 - (int) round((imagecolorat($image, $x, $y) & 255) / 255 * 127))); }
    }
    ob_start();
    imagepng($badge, null, 9);
    return (string) ob_get_clean();
};
