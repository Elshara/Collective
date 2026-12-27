<?php
return ['title' => 'Review', 'plural' => 'Reviews', 'also' => ['rating', 'opinion'], 'icon' => 'star', 'address' => 'reviews', 'order' => 20, 'on' => false, 'display' => 'list', 'schema' => 'Review',
    'fields' => [
        'title' => ['title' => 'In a few words', 'ask' => 'What do you think, in a few words?', 'required' => true],
        'about_idea' => ['type' => 'idea', 'title' => 'What is it about?', 'show' => 'head', 'order' => 0],
        'stars' => ['type' => 'rating', 'title' => 'Rating', 'ask' => 'How good is it?', 'required' => true, 'filter' => true, 'sort' => true, 'show' => 'head', 'order' => 2],
        'good' => ['type' => 'lines', 'title' => 'What was good?', 'order' => 15, 'show' => 'facts'],
        'bad' => ['type' => 'lines', 'title' => 'What was not?', 'order' => 16, 'show' => 'facts'],
    ]];
