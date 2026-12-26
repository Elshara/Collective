<?php
return ['title' => 'Thing', 'plural' => 'Things', 'icon' => 'box', 'address' => 'things', 'prefix' => '', 'order' => 500, 'group' => 'content', 'on' => true,
    'display' => 'cards', 'sort' => 'newest', 'replies' => true, 'reactions' => true, 'schema' => 'CreativeWork', 'activity' => 'Note',
    'fields' => [
        'title' => ['type' => 'line', 'title' => 'Title', 'most' => 250, 'column' => true, 'show' => 'none', 'order' => 1],
        'text' => ['type' => 'rich', 'title' => 'Text', 'column' => true, 'show' => 'body', 'order' => 20],
        'tags' => ['type' => 'tags', 'title' => 'Tags', 'show' => 'tags', 'help' => 'Words by which others find it, separated by commas', 'order' => 80],
        'audience' => ['type' => 'audience', 'title' => 'Who can see it?', 'column' => true, 'show' => 'none', 'order' => 90, 'default' => 'everyone'],
        'place' => ['type' => 'place', 'title' => 'Where?', 'column' => true, 'show' => 'none', 'order' => 91, 'group' => 'More'],
        'pinned' => ['type' => 'yes', 'title' => 'Pinned', 'auto' => true, 'filter' => true],
        'locked' => ['type' => 'yes', 'title' => 'Closed', 'auto' => true, 'filter' => true],
        'position' => ['type' => 'number', 'title' => 'Position', 'auto' => true],
        'featured' => ['type' => 'moment', 'title' => 'Recommended', 'auto' => true, 'filter' => true],
        'came' => ['type' => 'number', 'title' => 'Import', 'auto' => true, 'inner' => true],
        'again' => ['type' => 'number', 'title' => 'Replaced by an import', 'auto' => true, 'inner' => true],
        'was' => ['type' => 'lines', 'title' => 'Earlier addresses', 'auto' => true, 'inner' => true, 'filter' => true],
        'language' => ['type' => 'language', 'title' => 'Language', 'column' => true, 'show' => 'none', 'order' => 95, 'group' => 'More'],
    ]];
