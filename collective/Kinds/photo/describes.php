<?php
namespace Collective;

/**
 * Adds the file, who has taken the picture and what others may do with it.
 *
 *     $facts = Thing::described(make('photo', ['image' => ['url' => '/files/a.jpg', 'type' => 'image/jpeg', 'width' => 800, 'height' => 600], 'licence' => 'by-sa'], ada()));
 *     [$facts['creditText'], $facts['license'], $facts['width']]  →  ['Ada', 'https://creativecommons.org/licenses/by-sa/4.0/', 800]
 */
return function (Thing $photo, \Closure $full): array {
    $file = File::list($photo->image)[0] ?? [];
    $licence = (string) $photo->licence;
    $author = $photo->author();
    return ['contentUrl' => isset($file['url']) ? $full((string) $file['url']) : null, 'width' => $file['width'] ?? null, 'height' => $file['height'] ?? null, 'creator' => ['@type' => 'Person', 'name' => $author->title, 'url' => $author->url(true)], 'creditText' => $author->title, 'copyrightNotice' => $author->title,
        'license' => $licence === 'cc0' ? 'https://creativecommons.org/publicdomain/zero/1.0/' : (str_starts_with($licence, 'by') ? "https://creativecommons.org/licenses/$licence/4.0/" : null), 'acquireLicensePage' => $licence !== '' ? $photo->url(true) : null, 'dateCreated' => $photo->taken ?: null];
};
