<?php
return ['title' => 'Page', 'plural' => 'Pages', 'about' => 'A page of your website that you arrange as you like', 'icon' => 'layout', 'address' => 'pages', 'order' => 30, 'group' => 'building', 'named' => true, 'replies' => false, 'reactions' => false, 'schema' => 'WebPage', 'who' => ['publish' => ['administrator', 'host']],
    'fields' => [
        'title' => ['required' => true],
        'name' => ['type' => 'name', 'title' => 'Address', 'column' => true, 'show' => 'none', 'order' => 2],
        'text' => ['show' => 'none', 'group' => 'More'],
        'blocks' => ['type' => 'blocks', 'title' => 'Content', 'show' => 'body', 'order' => 10],
        'summary' => ['type' => 'plain', 'title' => 'Description for search engines', 'most' => 300, 'column' => true, 'show' => 'none', 'order' => 40, 'group' => 'More'],
        'foot' => ['type' => 'yes', 'title' => 'Show it at the foot of every page', 'show' => 'none', 'filter' => true, 'order' => 42, 'group' => 'More'],
        'cover' => ['type' => 'picture', 'title' => 'Picture for social networks', 'show' => 'none', 'order' => 41, 'main' => true, 'group' => 'More'],
    ]];
