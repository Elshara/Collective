<?php
return ['title' => 'Measure', 'plural' => 'Measures', 'about' => 'A way to say what comes first in a list', 'icon' => 'gauge', 'address' => 'measures', 'order' => 63, 'group' => 'building', 'inner' => true, 'replies' => false, 'reactions' => false, 'who' => ['publish' => ['administrator', 'host']],
    'fields' => ['title' => ['title' => 'Name', 'help' => 'For example "Most helpful"', 'required' => true], 'text' => null,
        'weights' => ['type' => 'weights', 'title' => 'What counts how much?', 'required' => true, 'order' => 5],
        'fades' => ['type' => 'number', 'title' => 'After how many hours does it count half?', 'help' => 'Leave it empty if age does not matter', 'least' => 1, 'order' => 6],
        'tags' => null, 'audience' => null, 'place' => null, 'language' => null]];
