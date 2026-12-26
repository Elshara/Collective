<?php
return ['title' => 'Collection', 'plural' => 'Collections', 'also' => ['list', 'playlist', 'set'], 'about' => 'Ideas from anywhere, put together by hand, in an order of your own', 'icon' => 'library', 'address' => 'collections', 'order' => 26, 'schema' => 'Collection', 'activity' => 'OrderedCollection', 'collects_links' => true, 'attaches' => true,
    'fields' => ['title' => ['title' => 'Name', 'required' => true], 'cover' => ['type' => 'picture', 'title' => 'Cover', 'show' => 'head', 'order' => 5, 'main' => true], 'text' => ['title' => 'Description', 'size' => 'small'],
        'open' => ['type' => 'yes', 'title' => 'Others may add ideas', 'show' => 'none', 'order' => 30]]];
