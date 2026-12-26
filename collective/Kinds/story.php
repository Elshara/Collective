<?php
return ['title' => 'Story', 'plural' => 'Stories', 'also' => ['moment'], 'about' => 'A picture or a video that disappears after a day', 'icon' => 'circle-dashed', 'address' => 'stories', 'order' => 13, 'display' => 'stories', 'group' => 'moment', 'lasts' => 86400,
    'fields' => [
        'title' => null, 'tags' => null, 'language' => null,
        'file' => ['type' => 'file', 'title' => 'Picture or video', 'accept' => 'image,video', 'show' => 'head', 'order' => 1, 'main' => true],
        'text' => ['type' => 'plain', 'title' => 'Words', 'most' => 500, 'needs' => ['file']],
        'colour' => ['type' => 'colour', 'title' => 'Background', 'show' => 'none', 'order' => 30],
    ]];
