<?php
namespace Collective;

/**
 * Makes an element that shows what an address leads to, if its ending says that it is a picture, a sound or a video.
 *
 *     (string) Tool::media('https://roses.example/a.JPG?size=2', 'A rose')  →  '<img src="https://roses.example/a.JPG?size=2" alt="A rose">'
 *     (string) Tool::media('https://roses.example/a.mp3')  →  '<audio src="https://roses.example/a.mp3" controls preload="metadata"></audio>'
 *     Tool::media('https://roses.example/a.html')  →  null
 */
return function (string $address, ?string $title = null): ?Html {
    $ending = strtolower(pathinfo((string) parse_url($address, PHP_URL_PATH), PATHINFO_EXTENSION));
    return match (true) {
        in_array($ending, ['jpg', 'jpeg', 'jfif', 'png', 'apng', 'gif', 'webp', 'avif', 'svg', 'bmp', 'ico'], true) => Html::img(['src' => $address, 'alt' => (string) $title]),
        in_array($ending, ['mp3', 'oga', 'ogg', 'opus', 'm4a', 'aac', 'wav', 'flac', 'weba'], true) => Html::audio(['src' => $address, 'controls' => true, 'preload' => 'metadata', 'title' => $title]),
        in_array($ending, ['mp4', 'm4v', 'webm', 'ogv', 'mov'], true) => Html::video(['src' => $address, 'controls' => true, 'preload' => 'metadata', 'title' => $title]),
        default => null,
    };
};
