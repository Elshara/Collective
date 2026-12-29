<?php
/** A blank page: it holds texts, lists and buttons in an order of their own, and can point to everything that there is. What somebody has written about it itself stands first. */
return ['title' => 'Page', 'plural' => 'Pages', 'about' => 'A page of your website, such as the rules or who you are', 'icon' => 'layout', 'address' => 'pages', 'order' => 30, 'group' => 'building', 'menu' => 'build', 'holds' => ['text', 'view', 'action', 'toolbar'], 'refers' => true, 'named' => true, 'talk' => false, 'reacts' => false, 'schema' => 'WebPage', 'who' => ['publish' => ['administrator', 'host']],
    'fields' => [
        'title' => ['required' => true],
        'name' => ['type' => 'name', 'title' => 'Address', 'column' => true, 'show' => 'none', 'order' => 2],
        'text' => ['title' => 'Content', 'ask' => 'What stands on it?', 'why' => 'It can stay empty: you can put its parts on the page itself, one after the other.', 'size' => 'large', 'isAsked' => true, 'order' => 10],
        'menu' => \Collective\Field::inMenu(),
        'summary' => ['type' => 'plain', 'title' => 'Description for search engines', 'most' => 300, 'column' => true, 'show' => 'none', 'order' => 40, 'group' => 'More'],
        'cover' => ['type' => 'picture', 'title' => 'Picture for social networks', 'show' => 'none', 'order' => 41, 'main' => true, 'group' => 'More'],
    ]];
