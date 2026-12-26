<?php
namespace Collective;
return ['title' => 'Several pictures', 'icon' => 'images', 'group' => 'media', 'order' => 2, 'about' => 'Next to each other; a click makes them large', 'words' => 'gallery album photos', 'is' => 'div.gallery',
    'fields' => ['files' => ['title' => 'Pictures', 'type' => 'pictures', 'required' => true, 'most' => 60], 'caption' => ['title' => 'Caption', 'most' => 1000]],
    'make' => static function (array $values): Html {
        $gallery = Html::div(['class' => 'gallery'], array_map(static fn ($file) => Html::figure(Html::img(['src' => $file['url'], 'alt' => $file['alt'] ?? '', 'width' => $file['width'] ?? null, 'height' => $file['height'] ?? null])), $values['files']));
        return $values['caption'] ? Html::figure($gallery, Html::figcaption($values['caption'])) : $gallery;
    }];
