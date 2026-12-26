<?php
namespace Collective;

/**
 * Returns the code with which another website shows something from here.
 *
 *     Page::embedding('https://network.example/photos/25-roses', 'Roses')  →  '<iframe src="https://network.example/photos/25-roses/embed" title="Roses" width="600" height="420" loading="lazy" style="border:0;max-width:100%" allowfullscreen></iframe>'
 *     str_contains(Page::embedding('https://network.example/', 'All', 300, 200), 'src="https://network.example/embed"')  →  true
 */
return function (string $address, string $title, int $width = 600, int $height = 420): Html {
    [$path, $query] = explode('?', $address, 2) + [1 => ''];
    return Html::iframe(['src' => rtrim($path, '/') . '/embed' . ($query === '' ? '' : "?$query"), 'title' => $title, 'width' => $width, 'height' => $height, 'loading' => 'lazy', 'style' => 'border:0;max-width:100%', 'allowfullscreen' => true]);
};
