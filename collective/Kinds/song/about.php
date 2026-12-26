<?php
return ['title' => 'Song', 'plural' => 'Songs', 'section' => 'Music', 'also' => ['track', 'sound', 'recording'], 'about' => 'Music, a podcast episode or any other recording', 'icon' => 'music', 'address' => 'music', 'ratings' => true, 'order' => 6, 'display' => 'playlist', 'isPart' => true, 'schema' => 'AudioObject', 'activity' => 'Audio', 'many' => 'audio',
    'fields' => [
        'title' => ['title' => 'Title', 'required' => true],
        'sound' => ['type' => 'sound', 'title' => 'Recording', 'required' => true, 'show' => 'head', 'order' => 2, 'main' => true],
        'artist' => ['type' => 'line', 'title' => 'Artist', 'filter' => true, 'search' => true, 'order' => 3, 'brief' => true],
        'cover' => ['type' => 'picture', 'title' => 'Cover', 'show' => 'none', 'order' => 5, 'main' => true],
        'text' => ['title' => 'Description', 'size' => 'small'],
        'genre' => ['type' => 'line', 'title' => 'Genre', 'filter' => true, 'order' => 40, 'group' => 'More'],
        'download' => ['type' => 'yes', 'title' => 'Others may download it', 'show' => 'none', 'order' => 70, 'group' => 'More'],
    ]];
