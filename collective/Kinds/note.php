<?php
return ['title' => 'Note', 'plural' => 'Notes', 'heard' => static fn (array $signs): float => .2, 'also' => ['memo', 'wiki page'], 'about' => 'A page that everyone can improve, as in an encyclopedia', 'icon' => 'book-open', 'address' => 'notes', 'order' => 12, 'display' => 'list', 'sort' => 'changed', 'schema' => 'Article', 'activity' => 'Article',
    'who' => ['edit' => ['member', 'author'], 'fill' => ['member', 'author'], 'look_back' => ['member']], 'named' => true, 'prefix' => 'notes', 'holds' => ['note'], 'shows' => ['attached' => [], '*' => ['display' => 'list']],
    'fields' => [
        'title' => ['required' => true],
        'text' => ['required' => true, 'size' => 'large'],
    ]];
