<?php
namespace Collective;

/**
 * Shows a small picture of a file, or an icon for its type.
 *
 *     str_contains(File::thumbnail(['url' => '/files/ab/abc/roses.png', 'type' => 'image/png']), 'crop=1:1')  →  true
 *     str_contains(File::thumbnail(['url' => '/files/ab/abc/a.pdf', 'type' => 'application/pdf']), '#file-text')  →  true
 */
return function (array $file, int $size = 80): Html {
    $type = (string) ($file['type'] ?? '');
    if (! empty($file['poster'])) { return File::picture(['alt' => '', 'url' => $file['poster']], $size, '1:1', ['class' => 'thumbnail']); }
    if (str_starts_with($type, 'image/')) { return File::picture(['alt' => ''] + $file, $size, '1:1', ['class' => 'thumbnail']); }
    return Html::span(['class' => 'thumbnail'], Icon::show(File::icon($type)));
};
