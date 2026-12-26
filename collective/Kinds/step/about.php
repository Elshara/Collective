<?php
return ['title' => 'Step', 'plural' => 'Steps', 'also' => ['task', 'to-do'], 'about' => 'Something to do in a project', 'icon' => 'circle-check', 'address' => 'steps', 'order' => 27, 'places' => ['project'], 'display' => 'list', 'sort' => 'placed', 'schema' => 'Action',
    'fields' => [
        'title' => ['title' => 'What is to be done?', 'required' => true],
        'text' => ['title' => 'More about it', 'size' => 'small'],
        'helpers' => ['type' => 'people', 'title' => 'Who does it?', 'filter' => true, 'show' => 'facts', 'order' => 25],
        'ends' => ['type' => 'moment', 'title' => 'By when?', 'column' => true, 'show' => 'facts', 'order' => 26],
        'done' => ['type' => 'moment', 'title' => 'Done', 'auto' => true, 'filter' => true],
    ]];
