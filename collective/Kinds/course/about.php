<?php
return ['title' => 'Course', 'plural' => 'Courses', 'also' => ['class', 'training'], 'about' => 'Lessons that people take one after the other', 'icon' => 'graduation-cap', 'address' => 'courses', 'ratings' => true, 'order' => 17, 'on' => false, 'holds' => ['lesson'], 'shows' => ['attached' => []], 'schema' => 'Course', 'sells' => true,
    'fields' => [
        'title' => ['title' => 'Name', 'ask' => 'What is it called?', 'required' => true],
        'cover' => ['type' => 'picture', 'title' => 'Picture', 'show' => 'head', 'order' => 5, 'main' => true],
        'text' => ['title' => 'What will people learn?'],
        'level' => ['type' => 'choice', 'title' => 'For whom?', 'options' => ['start' => 'Beginners', 'middle' => 'Advanced', 'expert' => 'Experts', 'all' => 'Everyone'], 'filter' => true, 'show' => 'facts', 'order' => 25, 'brief' => true],
        'order_of' => ['type' => 'yes', 'title' => 'A lesson opens when the one before is finished', 'show' => 'none', 'order' => 26],
        'price' => ['type' => 'money', 'title' => 'Price', 'filter' => true, 'show' => 'facts', 'order' => 27, 'brief' => true],
    ]];
