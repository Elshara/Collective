<?php
namespace Collective;

/**
 * Shows pictures as a gallery, videos and sound with a player, and other files as a list to download.
 *
 *     $file = ['url' => '/files/a/b/roses.png', 'name' => 'roses.png', 'type' => 'image/png', 'width' => 80, 'height' => 60, 'alt' => 'Red roses'];
 *     str_contains((new Field('files', ['type' => 'files']))->show([$file]), 'alt="Red roses"')  →  true
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return File::gallery(File::list($value));
};
