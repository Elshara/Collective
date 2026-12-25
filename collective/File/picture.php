<?php
namespace Collective;

/**
 * Shows a picture in the size that the screen needs.
 *
 *     $file = ['url' => '/files/ab/abc/roses.png', 'width' => 2000, 'height' => 1000, 'alt' => 'Red roses'];
 *     (string) File::picture($file, 600)  →  '<img src="/files/ab/abc/roses.png?width=600" srcset="/files/ab/abc/roses.png?width=600 600w, /files/ab/abc/roses.png?width=1200 1200w" sizes="(max-width: 640px) 100vw, 600px" alt="Red roses" width="2000" height="1000" loading="lazy" decoding="async">'
 */
return function (array $file, int $width = 800, string $shape = '', array $attributes = []): Html {
    $url = $file['url'];
    $real = (int) ($file['width'] ?? 0);
    $isOwn = str_starts_with($url, '/files/') && ! str_ends_with(strtolower($url), '.svg');
    $larger = $isOwn && (! $real || $real > $width * 1.3);
    [$w, $h] = $shape === '' ? [$real, (int) ($file['height'] ?? 0)] : array_map('intval', explode(':', $shape));
    return Html::img(['src' => File::resized($url, $width, $shape), 'srcset' => $larger ? File::resized($url, $width, $shape) . " {$width}w, " . File::resized($url, 2 * $width, $shape) . ' ' . 2 * $width . 'w' : null, 'sizes' => $larger ? "(max-width: 640px) 100vw, {$width}px" : null,
        'alt' => $file['alt'] ?? '', 'width' => $shape === '' ? ($w ?: null) : $width, 'height' => $shape === '' ? ($h ?: null) : (int) round($width * $h / max(1, $w)), 'loading' => 'lazy', 'decoding' => 'async'] + $attributes);
};
