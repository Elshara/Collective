<?php
return ['title' => 'Kind of content', 'plural' => 'Kinds of content', 'about' => 'What people can post, with fields that you choose', 'icon' => 'shapes', 'address' => 'kinds', 'page' => 'idea', 'order' => 60, 'group' => 'building', 'inner' => true, 'talk' => false, 'reacts' => false, 'who' => ['publish' => ['administrator', 'host']],
    'fields' => [
        'title' => ['title' => 'Name of one', 'help' => 'For example "Recipe"', 'required' => true],
        'plural' => ['type' => 'line', 'title' => 'Name of several', 'help' => 'For example "Recipes"', 'required' => true, 'order' => 2],
        'name' => ['type' => 'name', 'title' => 'Name in the program', 'column' => true, 'show' => 'none', 'order' => 3, 'group' => 'More', 'isTaken' => static fn (string $name): bool => \Collective\Kinds::exists($name)],
        'address' => ['type' => 'name', 'title' => 'Address of the list', 'help' => 'What stands behind the name of the network, for example recipes', 'isTaken' => static fn (string $name): bool => in_array($name, \Collective\Page::TABS, true), 'show' => 'none', 'order' => 29, 'group' => 'More'],
        'text' => ['type' => 'line', 'title' => 'What is it for?', 'question' => 'why', 'order' => 4],
        'icon' => ['type' => 'icon', 'title' => 'Icon', 'default' => 'box', 'order' => 5],
        'fields' => ['type' => 'fields', 'title' => 'What is asked', 'help' => 'The fields of the form, in this order', 'order' => 10],
        'display' => ['type' => 'display', 'title' => 'How are they shown in lists?', 'default' => 'cards', 'order' => 20],
        'sort' => ['type' => 'measure', 'title' => 'What comes first?', 'default' => 'newest', 'order' => 21],
        'talk' => ['type' => 'yes', 'title' => 'People can comment', 'default' => true, 'order' => 22],
        'reacts' => ['type' => 'yes', 'title' => 'People can react', 'default' => true, 'order' => 23],
        'schema' => ['type' => 'line', 'title' => 'Type for search engines', 'help' => 'A type from schema.org, such as Recipe, Book or Place', 'order' => 30, 'group' => 'More'],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null,
    ]];
