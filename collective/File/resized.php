<?php
namespace Collective;

/**
 * Returns the address of a smaller copy of a picture. The copy is made when somebody asks for it for the first time.
 * Pictures from other places stay as they are.
 *
 *     File::resized('/files/ab/abc/roses.png', 100, '1:1')  →  '/files/ab/abc/roses.png?width=100&height=100&crop=1:1'
 *     File::resized('/files/ab/abc/roses.png', 600)  →  '/files/ab/abc/roses.png?width=600'
 *     File::resized('https://other.example/a.png', 100)  →  'https://other.example/a.png'
 */
return function (string $url, int $width, string $shape = ''): string {
    if (! str_starts_with($url, '/files/') || preg_match('/\.svg$/i', $url)) { return $url; }
    [$w, $h] = explode(':', $shape) + [1, 1];
    return "$url?width=$width" . ($shape === '' ? '' : '&height=' . (int) round($width * (int) $h / max(1, (int) $w)) . "&crop=$shape");
};
