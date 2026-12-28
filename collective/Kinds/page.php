<?php
return ['title' => 'Page', 'plural' => 'Pages', 'about' => 'A page of your website, such as the rules or who you are', 'icon' => 'layout', 'address' => 'pages', 'order' => 30, 'group' => 'building', 'named' => true, 'talk' => false, 'reacts' => false, 'schema' => 'WebPage', 'who' => ['publish' => ['administrator', 'host']],
    'fields' => [
        'title' => ['required' => true],
        'name' => ['type' => 'name', 'title' => 'Address', 'column' => true, 'show' => 'none', 'order' => 2],
        'text' => ['title' => 'Content', 'ask' => 'What stands on it?', 'size' => 'large', 'isAsked' => true, 'order' => 10],
        'summary' => ['type' => 'plain', 'title' => 'Description for search engines', 'most' => 300, 'column' => true, 'show' => 'none', 'order' => 40, 'group' => 'More'],
        'foot' => ['type' => 'yes', 'title' => 'Show it at the foot of every page', 'show' => 'none', 'filter' => true, 'order' => 42, 'group' => 'More'],
        'cover' => ['type' => 'picture', 'title' => 'Picture for social networks', 'show' => 'none', 'order' => 41, 'main' => true, 'group' => 'More'],
    ]];
