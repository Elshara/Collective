<?php
namespace Collective;

/**
 * Returns the icon of the network as PNG in one of the usual sizes: the picture that the owner has chosen, or the sign
 * that is drawn from its name and colour.
 *
 *     getimagesizefromstring(Picture::icon(100))[0]  →  128
 *     getimagesizefromstring(Picture::icon(5000, true))[0]  →  512
 */
return function (int $wanted, bool $isWhole = false): string {
    $size = 512;
    foreach ([16, 32, 48, 64, 96, 128, 180, 192, 256, 384] as $one) { if ($one >= $wanted) { $size = $one; break; } }
    $own = (string) Setting::get('icon');
    $colour = (string) (Look::of()['accent'] ?? '');
    if (! preg_match('/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $colour)) { $colour = '#1d6b52'; }
    $name = (string) Setting::get('name');
    return Cache::of('icon-' . substr(md5("$own|$colour|" . mb_substr($name, 0, 1)), 0, 12) . "-$size" . ($isWhole ? '-whole' : ''), 30 * 86400, static function () use ($own, $colour, $name, $size, $isWhole): string {
        $found = preg_match('@^/files/\w\w/([\w-]+)/([^/?]+)$@', rawurldecode($own), $match) ? Files::path($match[1], $match[2]) : '';
        $is = $found !== '' && is_file($found) ? @getimagesize($found) : false;
        $picture = $is && $is[0] * $is[1] <= 16000000 && function_exists('imagecreatefromstring') ? @imagecreatefromstring((string) file_get_contents($found)) : false;
        if (! $picture) { return Picture::mark($name, $size, $colour, $isWhole); }
        $side = min($is[0], $is[1]);
        $inside = $isWhole ? (int) round($size * .8) : $size; // phones cut away the corners
        $image = imagecreatetruecolor($size, $size);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilledrectangle($image, 0, 0, $size, $size, $isWhole ? imagecolorallocate($image, 255, 255, 255) : imagecolorallocatealpha($image, 0, 0, 0, 127));
        if ($isWhole) { imagealphablending($image, true); }
        imagecopyresampled($image, $picture, intdiv($size - $inside, 2), intdiv($size - $inside, 2), intdiv($is[0] - $side, 2), intdiv($is[1] - $side, 2), $inside, $inside, $side, $side);
        ob_start();
        imagepng($image, null, 9);
        return (string) ob_get_clean();
    });
};
