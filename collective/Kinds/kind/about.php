<?php
return ['title' => 'Kind of content', 'plural' => 'Kinds of content', 'about' => 'What people can post, with fields that you choose', 'icon' => 'shapes', 'address' => 'kinds', 'page' => 'idea', 'order' => 60, 'group' => 'building', 'inner' => true, 'talk' => false, 'reacts' => false, 'who' => ['publish' => ['administrator', 'host']],
    'fields' => [
        'title' => ['title' => 'Name of one', 'ask' => 'What is one of them called?', 'help' => 'For example "Recipe"', 'required' => true],
        'plural' => ['type' => 'line', 'title' => 'Name of several', 'ask' => 'What are several of them called?', 'help' => 'For example "Recipes"', 'required' => true, 'order' => 2],
        'name' => ['type' => 'name', 'title' => 'Name in the program', 'column' => true, 'show' => 'none', 'order' => 3, 'group' => 'More', 'isTaken' => static fn (string $name): bool => \Collective\Kinds::exists($name)],
        'address' => ['type' => 'name', 'title' => 'Address of the list', 'ask' => 'Under which address is the list?', 'help' => 'What stands behind the name of the network, for example recipes', 'isTaken' => static fn (string $name): bool => in_array($name, \Collective\Page::TABS, true), 'show' => 'none', 'order' => 29, 'group' => 'More'],
        'text' => ['type' => 'line', 'title' => 'What is it for?', 'question' => 'why', 'order' => 4],
        'icon' => ['type' => 'icon', 'title' => 'Icon', 'ask' => 'Which icon stands for them?', 'default' => 'box', 'order' => 5],
        'fields' => ['type' => 'fields', 'title' => 'What is asked', 'ask' => 'What is asked for each one?', 'help' => 'The fields of the form, in this order', 'order' => 10],
        'display' => ['type' => 'display', 'title' => 'How are they shown in lists?', 'default' => 'cards', 'order' => 20],
        'sort' => ['type' => 'measure', 'title' => 'What comes first?', 'default' => 'newest', 'order' => 21],
        'talk' => ['type' => 'yes', 'title' => 'People can comment', 'ask' => 'Can people comment?', 'default' => true, 'order' => 22],
        'reacts' => ['type' => 'yes', 'title' => 'People can react', 'ask' => 'Can people react?', 'default' => true, 'order' => 23],
        'sees' => ['type' => 'choice', 'title' => 'Who can see them', 'ask' => 'Who can see what people add?', 'options' => static fn () => \Collective\Kind::audiences(), 'literal' => true, 'order' => 24],
        'guests' => ['type' => 'choices', 'title' => 'What visitors can begin', 'ask' => 'What can visitors begin before they have an account?', 'help' => 'They say who they are at the end, and what they have begun is kept.', 'without' => 'Nothing', 'options' => static fn () => ['publish' => 'add one', 'reply' => 'comment', 'like' => 'react', 'vote' => 'vote', 'attend' => 'say whether they come', 'fill_in' => 'fill in the blanks', 'join' => 'join', 'follow' => 'follow'], 'order' => 25],
        'schema' => ['type' => 'line', 'title' => 'Type for search engines', 'ask' => 'What are they for search engines?', 'help' => 'A type from schema.org, such as Recipe, Book or Place', 'order' => 30, 'group' => 'More'],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null,
    ]];
