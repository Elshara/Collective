<?php
/** In the program, it is a measure. People read what it does: it says what comes first in a list. */
return ['title' => 'Sort order', 'plural' => 'Sort orders', 'also' => ['ranking', 'measure', 'sorting'], 'about' => 'What comes first in a list: you say what counts how much', 'icon' => 'gauge', 'address' => 'sort-orders', 'order' => 63, 'group' => 'building', 'menu' => 'build', 'inner' => true, 'talk' => false, 'reacts' => false, 'who' => ['publish' => ['administrator', 'host']],
    'fields' => ['title' => ['title' => 'Name', 'ask' => 'What is it called?', 'help' => 'For example "Most helpful"', 'required' => true], 'text' => null,
        'weights' => ['type' => 'weights', 'title' => 'What counts how much?', 'ask' => 'What counts how much?', 'help' => 'What has the most points comes first.', 'required' => true, 'order' => 5],
        'fades' => ['type' => 'number', 'title' => 'After how many hours does it count half?', 'help' => 'Leave it empty if age does not matter', 'least' => 1, 'order' => 6],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null]];
