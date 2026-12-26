<?php
return ['title' => 'Note', 'plural' => 'Notes', 'also' => ['memo', 'wiki page'], 'about' => 'A page that everyone can improve, as in an encyclopedia', 'icon' => 'book-open', 'address' => 'notes', 'order' => 12, 'display' => 'list', 'sort' => 'changed', 'schema' => 'Article', 'activity' => 'Article',
    'who' => ['edit' => ['member', 'author']], 'named' => true, 'prefix' => 'notes',
    'fields' => [
        'title' => ['required' => true],
        'text' => ['required' => true, 'size' => 'large'],
        'parent_note' => ['type' => 'idea', 'title' => 'Belongs under', 'kinds' => ['note'], 'order' => 60, 'group' => 'More'],
    ]];
