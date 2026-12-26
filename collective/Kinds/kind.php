<?php
return ['title' => 'Kind of content', 'plural' => 'Kinds of content', 'about' => 'What people can post, with fields that you choose', 'icon' => 'shapes', 'address' => 'kinds', 'page' => 'idea', 'order' => 60, 'group' => 'building', 'inner' => true, 'replies' => false, 'reactions' => false, 'who' => ['publish' => ['administrator', 'host']],
    'fields' => [
        'title' => ['title' => 'Name of one', 'help' => 'For example "Recipe"', 'required' => true],
        'plural' => ['type' => 'line', 'title' => 'Name of several', 'help' => 'For example "Recipes"', 'required' => true, 'order' => 2],
        'name' => ['type' => 'name', 'title' => 'Name in the program', 'column' => true, 'show' => 'none', 'order' => 3, 'group' => 'More'],
        'text' => ['type' => 'line', 'title' => 'What is it for?', 'order' => 4],
        'icon' => ['type' => 'icon', 'title' => 'Icon', 'default' => 'box', 'order' => 5],
        'fields' => ['type' => 'fields', 'title' => 'Fields', 'order' => 10, 'show' => 'none'],
        'display' => ['type' => 'display', 'title' => 'How are they shown in lists?', 'default' => 'cards', 'order' => 20],
        'sort' => ['type' => 'measure', 'title' => 'What comes first?', 'default' => 'newest', 'order' => 21],
        'replies' => ['type' => 'yes', 'title' => 'People can comment', 'default' => true, 'order' => 22],
        'schema' => ['type' => 'line', 'title' => 'Type for search engines', 'help' => 'A type from schema.org, such as Recipe, Book or Place', 'order' => 30, 'group' => 'More'],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null,
    ]];
