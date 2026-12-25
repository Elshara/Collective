<?php
namespace Collective;

/**
 * Shows the picture.
 *
 *     $file = ['url' => '/files/a/b/roses.png', 'name' => 'roses.png', 'type' => 'image/png', 'width' => 80, 'height' => 60, 'alt' => 'Red roses'];
 *     str_contains((new Field('cover', ['type' => 'picture']))->show($file), 'alt="Red roses"')  →  true
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    $files = File::list($value);
    return $files ? Html::figure(['class' => 'picture'], File::picture($files[0], 1200)) : Html::raw('');
};
