<?php
return ['title' => 'Place to share', 'plural' => 'Places to share', 'about' => 'Another network or program to which people can pass something on', 'icon' => 'share-2', 'address' => 'outlets', 'order' => 70, 'group' => 'building', 'menu' => 'settings', 'inner' => true, 'talk' => false, 'reacts' => false, 'who' => ['publish' => ['administrator']],
    'fields' => ['title' => ['title' => 'Name', 'required' => true], 'text' => null, 'icon' => ['type' => 'icon', 'title' => 'Icon', 'order' => 3],
        'pattern' => ['type' => 'line', 'title' => 'Address', 'required' => true, 'order' => 4, 'example' => 'https://example.com/new?address={url}&title={title}', 'help' => 'These words are filled in: {url}, {title}, {text}, {words} (text and address), {picture}, {server}'],
        'asks' => ['type' => 'line', 'title' => 'Example of a server, if people have to say where their account is', 'order' => 5], 'tags' => null, 'audience' => null, 'place' => null, 'language' => null]];
