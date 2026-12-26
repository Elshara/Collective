<?php
return ['title' => 'Album', 'plural' => 'Albums', 'also' => ['gallery'], 'about' => 'Photos, videos or songs that belong together', 'icon' => 'images', 'address' => 'albums', 'order' => 4, 'holds' => ['photo', 'video', 'song'], 'attaches' => true, 'schema' => 'Collection', 'activity' => 'Collection',
    'fields' => [
        'title' => ['title' => 'Name', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Cover', 'help' => 'If empty, the first photo is used', 'show' => 'head', 'order' => 5, 'main' => true],
        'text' => ['title' => 'Description', 'size' => 'small'],
    ]];
