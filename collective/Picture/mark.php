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
    $large = $size * ($size <= 256 ? 4 : 2); // drawn larger, so that the edges become smooth
    $rgb = static fn (string $hex) => array_map('hexdec', str_split(strlen($hex) === 4 ? preg_replace('/#(.)(.)(.)/', '$1$1$2$2$3$3', $hex) : ltrim($hex, '#'), 2));
    $image = imagecreatetruecolor($large, $large);
    imagealphablending($image, false);
    imagefilledrectangle($image, 0, 0, $large, $large, imagecolorallocatealpha($image, 0, 0, 0, 127));
    $ground = imagecolorallocate($image, ...$rgb($colour));
    if ($isWhole) { imagefilledrectangle($image, 0, 0, $large, $large, $ground); }
    else {
        $r = (int) ($large * .22);
        imagefilledrectangle($image, $r, 0, $large - $r - 1, $large, $ground);
        imagefilledrectangle($image, 0, $r, $large, $large - $r - 1, $ground);
        foreach ([[$r, $r], [$large - $r - 1, $r], [$r, $large - $r - 1], [$large - $r - 1, $large - $r - 1]] as [$x, $y]) { imagefilledellipse($image, $x, $y, 2 * $r, 2 * $r, $ground); }
    }
    imagealphablending($image, true);
    $light = Look::contrast($colour, '#ffffff') >= 3 ? [255, 255, 255] : [17, 17, 17];
    $scale = $large / 100 * ($isWhole ? .52 : .64);
    $place = static fn (float $n) => $large / 2 + ($n - 50) * $scale;
    $path = Picture::letter($name);
    if ($path !== null) {
        $ink = imagecolorallocate($image, ...$light);
        $thick = 14 * $scale;
        foreach (Picture::strokes($path) as $line) {
            foreach ($line as $n => [$x, $y]) {
                imagefilledellipse($image, (int) round($place($x)), (int) round($place($y)), (int) round($thick), (int) round($thick), $ink);
                if (! $n) { continue; }
                [$fromX, $fromY] = $line[$n - 1];
                $length = hypot($x - $fromX, $y - $fromY) ?: 1;
                $dx = -($y - $fromY) / $length * 7; $dy = ($x - $fromX) / $length * 7;
                imagefilledpolygon($image, array_map(static fn ($point) => (int) round($place($point)), [$fromX + $dx, $fromY + $dy, $x + $dx, $y + $dy, $x - $dx, $y - $dy, $fromX - $dx, $fromY - $dy]), $ink);
            }
        }
    } else {
        $petal = imagecolorallocatealpha($image, ...[...$light, 62]);
        for ($n = 0; $n < 6; $n++) { $angle = $n * M_PI / 3; imagefilledellipse($image, (int) round($place(50 + 21 * sin($angle))), (int) round($place(50 - 21 * cos($angle))), (int) round(44 * $scale), (int) round(44 * $scale), $petal); }
    }
    $small = imagecreatetruecolor($size, $size);
    imagealphablending($small, false);
    imagesavealpha($small, true);
    imagecopyresampled($small, $image, 0, 0, 0, 0, $size, $size, $large, $large);
    ob_start();
    imagepng($small, null, 9);
    return (string) ob_get_clean();
};
